#!/bin/zsh
# CoreShop testing kit: checks the videos of a recording run.
# Usage: verify-videos.sh <run dir>: every video decodes completely (all frames, no decoder errors), duration > 0,
# packet timestamps strictly increasing, and every scenario video is listed in index.html (needs ffprobe).
R=$1; bad=0; n=0
for v in $(find "$R" -name '[0-9][0-9][0-9][0-9]-*.mp4' -o -name '_feature.mp4'); do
  n=$((n+1))
  out=$(ffprobe -v error -count_frames -show_entries format=duration:stream=nb_read_frames,nb_frames -of csv=p=0 "$v" 2>&1)
  d=$(echo "$out" | tail -1); s=$(echo "$out" | head -1)
  mono=$(ffprobe -v error -select_streams v -show_entries packet=dts -of csv=p=0 "$v" | awk 'NR>1 && $1<=p {b++} {p=$1} END {print b+0}')
  frames=$(echo "$s" | cut -d, -f1); read=$(echo "$s" | cut -d, -f2)
  if [ $(echo "$out" | wc -l) -ne 2 ] || [ "$frames" != "$read" ] || [ "$mono" != 0 ] || [ "$(echo "$d > 0" | bc)" != 1 ]; then bad=$((bad+1)); echo "BAD $v $out mono=$mono"; fi
done
listed=$(grep -o '"video":"[^"]*[0-9]\{4\}-[^"]*\.mp4"' "$R"/index.html | sort -u | wc -l | tr -d ' ')
onDisk=$(find "$R" -name '[0-9][0-9][0-9][0-9]-*.mp4' | wc -l | tr -d ' ')
echo "checked $n videos, bad $bad; scenario videos on disk $onDisk, scenario videos listed in index $listed"
