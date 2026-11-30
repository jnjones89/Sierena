import json, sys, os, soundfile as sf, numpy as np
from kokoro_onnx import Kokoro
k = Kokoro('/home/claude/assets/kokoro-v1.0.onnx', '/home/claude/assets/voices-v1.0.bin')
vo = json.load(open('/home/claude/scripts/vo.json'))
only = sys.argv[1:] or list(vo)
out = '/home/claude/build/vo'; os.makedirs(out, exist_ok=True)
lens = {}
for vid in only:
    for key, text in vo[vid]:
        a, sr = k.create(text, voice='af_heart', speed=0.97, lang='en-us')
        # trim silence edges
        nz = np.where(np.abs(a) > 0.01)[0]
        a = a[max(0, nz[0]-800): nz[-1]+2400]
        sf.write(f'{out}/{vid}_{key}.wav', a, sr)
        lens[f'{vid}_{key}'] = round(len(a)/sr, 2)
        print(vid, key, lens[f'{vid}_{key}'], flush=True)
old = json.load(open(f'{out}/lens.json')) if os.path.exists(f'{out}/lens.json') else {}
old.update(lens); json.dump(old, open(f'{out}/lens.json', 'w'), indent=1)
