#!/usr/bin/env python3
"""Summarize a NexDesk tickets CSV export without requiring a database driver.

Usage: python3 python/analyze_report.py path/to/nexdesk-tickets.csv
The CSV is exported by the administrator Reports page.
"""
import csv
import sys
from collections import Counter
from pathlib import Path


def main() -> int:
    if len(sys.argv) != 2:
        print("Usage: python3 python/analyze_report.py tickets.csv", file=sys.stderr)
        return 2
    path = Path(sys.argv[1])
    try:
        with path.open(newline="", encoding="utf-8-sig") as handle:
            rows = list(csv.DictReader(handle))
    except OSError as exc:
        print(f"Could not read report: {exc}", file=sys.stderr)
        return 1
    print(f"NexDesk report summary — {len(rows)} tickets")
    monthly = Counter((row.get("Created at", "")[:7] or "Unknown") for row in rows)
    print("\nMonthly ticket trend")
    for month, count in sorted(monthly.items()):
        print(f"  {month}: {count}")
    for label, field in (("By status", "Status"), ("By priority", "Priority"), ("By category", "Category"), ("Technician workload", "Technician")):
        print(f"\n{label}")
        counts = Counter(row.get(field, "") or "Unassigned" for row in rows)
        for key, count in counts.most_common():
            print(f"  {key}: {count}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
