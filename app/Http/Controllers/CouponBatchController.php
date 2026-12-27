<?php

namespace App\Http\Controllers;

use App\Domain\Promotions\Coupon;
use App\Domain\Promotions\CouponBatch;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CouponBatchController extends Controller
{
    public function index(): View
    {
        return view('admin.coupons.batches', [
            'batches' => CouponBatch::query()->with('template:id,code')->latest()->orderBy('id')->paginate(20),
        ]);
    }

    public function store(Request $request, Coupon $coupon): RedirectResponse
    {
        $data = $request->validate([
            'operation_id' => ['required', 'uuid:4'],
            'quantity' => ['required', 'integer', 'between:1,100'],
        ]);
        $batchId = strtolower($data['operation_id']);
        $quantity = (int) $data['quantity'];
        $actor = $request->user()?->id;

        try {
            DB::transaction(function () use ($coupon, $batchId, $quantity, $actor) {
                $template = Coupon::query()->lockForUpdate()->findOrFail($coupon->id);
                $previous = CouponBatch::query()->find($batchId);
                if ($previous !== null) {
                    if ($previous->template_id !== $template->id || $previous->quantity !== $quantity || $previous->created_by !== $actor) {
                        throw ValidationException::withMessages(['quantity' => 'Bu form daha önce kullanıldı. Sayfayı yenileyip tekrar deneyin.']);
                    }

                    return;
                }

                if ($template->coupon_batch_id !== null || ! $template->enabled || ($template->ends_at !== null && $template->ends_at <= now())) {
                    throw ValidationException::withMessages(['quantity' => 'Etkin ve süresi dolmamış bir şablon kupon seçin.']);
                }

                CouponBatch::query()->create([
                    'id' => $batchId, 'template_id' => $template->id, 'created_by' => $actor, 'quantity' => $quantity,
                ]);
                for ($index = 0; $index < $quantity; $index++) {
                    $copy = $template->replicate();
                    $copy->forceFill([
                        'code' => 'K'.strtoupper(bin2hex(random_bytes(12))),
                        'coupon_batch_id' => $batchId,
                        'limit_total' => 1,
                    ])->saveOrFail();
                }

                $this->audit($actor, 'coupon_batch.created', $batchId);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['quantity' => 'Kupon grubu kaydedilemedi. Sayfayı yenileyip tekrar deneyin.']);
        }

        return to_route('admin.coupons.batches')->with('notice', 'Kupon grubu hazır.');
    }

    public function export(Request $request, CouponBatch $batch): StreamedResponse
    {
        $this->audit($request->user()?->id, 'coupon_batch.exported', $batch->id);

        return response()->streamDownload(function () use ($batch) {
            $stream = fopen('php://output', 'w');
            if ($stream === false) {
                return;
            }

            fputcsv($stream, ['Kupon kodu'], ',', '"', '');
            foreach ($batch->coupons()->orderBy('id')->pluck('code') as $code) {
                fputcsv($stream, [$code], ',', '"', '');
            }
            fclose($stream);
        }, 'kuponlar-'.$batch->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function audit(?int $actor, string $event, string $batchId): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $actor, 'event' => $event,
            'context' => json_encode(['batch_id' => $batchId], JSON_THROW_ON_ERROR), 'created_at' => now(),
        ]);
    }
}
