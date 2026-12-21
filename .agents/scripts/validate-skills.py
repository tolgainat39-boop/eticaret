#!/usr/bin/env python3
"""Check skill metadata, linked resources and duplicated instructions."""
from pathlib import Path
import re
import sys


def validate(root: Path) -> list[str]:
    errors = []
    descriptions: dict[str, str] = {}
    instructions: dict[str, str] = {}
    skills = sorted(root.glob("*/SKILL.md"))
    if not skills:
        return ["Beceri bulunamadı."]

    for markdown in skills:
        name = markdown.parent.name
        parts = markdown.read_text(encoding="utf-8").split("---\n", 2)
        if len(parts) != 3 or parts[0]:
            errors.append(f"{name}: frontmatter eksik")
            continue
        _, metadata, body = parts
        fields = dict(re.findall(r"^(name|description): (.+)$", metadata, re.M))
        if fields.get("name") != name or not re.fullmatch(r"[a-z0-9]+(?:-[a-z0-9]+)*", name):
            errors.append(f"{name}: geçersiz beceri adı")
        description = fields.get("description", "").strip('" ')
        if not description or description in descriptions:
            errors.append(f"{name}: açıklama eksik veya tekrarlanmış")
        descriptions[description] = name
        for sentence in re.findall(r"^\d+\. (.+)$", body, re.M):
            key = re.sub(r"[^\w]+", " ", sentence.casefold()).strip()
            if key in instructions:
                errors.append(f"{name}: {instructions[key]} ile yinelenen talimat")
            instructions[key] = name
        for reference in re.findall(r"\]\((references/[^)]+)\)", body):
            if not (markdown.parent / reference).is_file():
                errors.append(f"{name}: eksik kaynak {reference}")
        ui = markdown.parent / "agents/openai.yaml"
        if not ui.is_file() or f"${name} " not in ui.read_text(encoding="utf-8"):
            errors.append(f"{name}: UI çağırma metadatası eksik")
    return errors


if __name__ == "__main__":
    skill_root = Path(__file__).resolve().parents[1] / "skills"
    problems = validate(skill_root)
    if problems:
        print("\n".join(problems), file=sys.stderr)
        sys.exit(1)
    print(f"{len(list(skill_root.glob('*/SKILL.md')))} beceri doğrulandı.")
