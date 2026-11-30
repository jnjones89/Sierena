import json, subprocess, sys, os
from scenes import LEAD
PLAN = json.load(open('/home/claude/build/plan.json'))
B = '/home/claude/build'
def run(c): subprocess.run(c, check=True)
for v in sys.argv[1:] or PLAN:
    scenes = PLAN[v]
    with open(f'{B}/{v}_list.txt', 'w') as f:
        for n, _ in scenes: f.write(f"file '{B}/parts/{n}.mp4'\n")
    total = sum(d for _, d in scenes)
    # voice track: each clip placed at its scene start + LEAD
    inputs, filt, t = [], [], 0.0
    for i, (n, d) in enumerate(scenes):
        inputs += ['-i', f'{B}/vo/{n}.wav']
        filt.append(f'[{i}]aresample=48000,adelay={int((t+LEAD)*1000)}:all=1[v{i}]'); t += d
    mix = ''.join(f'[v{i}]' for i in range(len(scenes)))
    run(['python3', '-I', '/home/claude/scripts/music.py', str(total), f'{B}/{v}_music.wav'])
    inputs += ['-i', f'{B}/{v}_music.wav']; m = len(scenes)
    fc = ';'.join(filt) + f';{mix}amix=inputs={m}:normalize=0[vo];[{m}]aresample=48000,volume=0.22[mu];' \
         f'[mu][vo]sidechaincompress=threshold=0.05:ratio=4:attack=50:release=600[duck];[vo][duck]amix=inputs=2:normalize=0,loudnorm=I=-16:TP=-1.5:LRA=11[a]'
    # need vo twice: split
    fc = fc.replace(f'{mix}amix=inputs={m}:normalize=0[vo]', f'{mix}amix=inputs={m}:normalize=0,apad,asplit[vo][vo2]').replace('[mu][vo]side', '[mu][vo2]side')
    run(['ffmpeg', '-v', 'error', '-y', *inputs, '-filter_complex', fc, '-map', '[a]', '-t', f'{total:.2f}', '-c:a', 'aac', '-b:a', '160k', f'{B}/{v}_audio.m4a'])
    run(['ffmpeg', '-v', 'error', '-y', '-f', 'concat', '-safe', '0', '-i', f'{B}/{v}_list.txt', '-c', 'copy', f'{B}/{v}_silent.mp4'])
    run(['ffmpeg', '-v', 'error', '-y', '-i', f'{B}/{v}_silent.mp4', '-i', f'{B}/{v}_audio.m4a', '-map', '0:v', '-map', '1:a', '-c:v', 'copy', '-c:a', 'copy',
         '-movflags', '+faststart', '-shortest', f'{B}/{v}.tmp.mp4'])
    os.replace(f'{B}/{v}.tmp.mp4', f'{B}/{v}.mp4'); print(v, round(total, 1))
