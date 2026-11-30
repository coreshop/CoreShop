#!/usr/bin/env python3
"""CoreShop testing kit: joins the feature videos of a recording run into one video per profile, with a chapter
per feature.

Usage: profile-videos.py <run dir>
Writes <run dir>/<profile>.mp4 for every profile directory (stream copy, no re-encoding). Profile titles:
TESTKIT_VIDEO_TITLES="ui_studio=Pimcore Studio;ui=Storefront" (CoreShop's names are the default).
"""
import glob
import json
import os
import subprocess
import sys

run = os.path.abspath(sys.argv[1])
NAMES = {"ui_studio": "Pimcore Studio", "ui": "Storefront", "ui_precision": "Storefront (Precision)", "ui_cache": "Storefront (Full Page Cache)"}
for pair in filter(None, os.environ.get("TESTKIT_VIDEO_TITLES", "").split(";")):
    key, _, title = pair.partition("=")
    NAMES[key.strip()] = title.strip()


def duration(path):
    out = subprocess.run(["ffprobe", "-v", "error", "-show_entries", "format=duration", "-of", "csv=p=0", path],
                         capture_output=True, text=True, check=True).stdout.strip()
    return float(out)


def feature_title(directory):
    for meta in sorted(glob.glob(os.path.join(directory, "*.json"))):
        try:
            data = json.load(open(meta))
            return data["feature"].get("title") or data["feature"].get("name") or os.path.basename(directory)
        except Exception:
            continue
    return os.path.basename(directory)


for profile in sorted(d for d in os.listdir(run) if os.path.isdir(os.path.join(run, d))):
    videos = sorted(glob.glob(os.path.join(run, profile, "**", "_feature.mp4"), recursive=True))
    if not videos:
        continue

    concat = os.path.join(run, f".{profile}.concat.txt")
    chapters = os.path.join(run, f".{profile}.chapters.txt")
    start = 0.0
    with open(concat, "w") as c, open(chapters, "w") as m:
        m.write(";FFMETADATA1\n")
        m.write(f"title={os.environ.get('TESTKIT_VIDEO_TITLE_PREFIX', 'CoreShop Behat')}: {NAMES.get(profile, profile)}\n")
        for video in videos:
            area = os.path.relpath(os.path.dirname(os.path.dirname(video)), os.path.join(run, profile))
            title = f"{area} / {feature_title(os.path.dirname(video))}"
            length = duration(video)
            c.write("file '" + video.replace("'", "'\\''") + "'\n")
            m.write("\n[CHAPTER]\nTIMEBASE=1/1000\n")
            m.write(f"START={int(start * 1000)}\nEND={int((start + length) * 1000)}\n")
            m.write("title=" + title.replace("=", "\\=").replace(";", "\\;").replace("#", "\\#") + "\n")
            start += length

    out = os.path.join(run, f"{profile}.mp4")
    subprocess.run(["ffmpeg", "-v", "error", "-y", "-f", "concat", "-safe", "0", "-i", concat, "-i", chapters,
                    "-map", "0", "-map_metadata", "1", "-map_chapters", "1", "-c", "copy",
                    "-movflags", "+faststart", out], check=True)
    os.remove(concat)
    os.remove(chapters)

    size = os.path.getsize(out) / 1024 / 1024
    total = duration(out)
    print(f"{profile}: {len(videos)} features, {int(total // 3600)}h{int(total % 3600 // 60):02d}m{int(total % 60):02d}s, {size:.0f} MB -> {out}")
