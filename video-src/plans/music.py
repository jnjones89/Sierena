import numpy as np, soundfile as sf, sys
SR = 24000
dur = float(sys.argv[1]); out = sys.argv[2]
t = np.arange(int(SR * dur)) / SR
def hz(n): return 440 * 2 ** ((n - 69) / 12)
prog = [[53, 57, 60, 64], [57, 60, 64, 67], [50, 53, 57, 60], [46, 50, 53, 57]]  # Fmaj7 Am7 Dm7 Bbmaj7
bar = 4.0
y = np.zeros_like(t)
for i in range(int(dur // bar) + 1):
    ch = prog[i % 4]; s0 = int(i * bar * SR); s1 = min(len(t), int((i + 1) * bar * SR + SR))
    tt = t[s0:s1] - i * bar
    env = np.minimum(1, tt / 1.2) * np.exp(-np.maximum(0, tt - bar) * 3)
    for n in ch:
        f = hz(n)
        y[s0:s1] += env * (np.sin(2 * np.pi * f * tt) + .25 * np.sin(2 * np.pi * 2 * f * tt + .3)) * .09
    # soft bell arpeggio
    for j, n in enumerate(ch + [ch[2] + 12]):
        b0 = s0 + int(j * 0.75 * SR)
        if b0 >= len(t): break
        bt = t[b0:min(len(t), b0 + 2 * SR)] - t[b0]
        y[b0:b0 + len(bt)] += np.sin(2 * np.pi * hz(n + 12) * bt) * np.exp(-bt * 2.2) * .035
# gentle lowpass + fades
k = np.ones(9) / 9; y = np.convolve(y, k, 'same')
fade = int(2.5 * SR); y[:fade] *= np.linspace(0, 1, fade); y[-fade:] *= np.linspace(1, 0, fade)
y = y / np.max(np.abs(y)) * 0.5
sf.write(out, np.stack([y, y], 1), SR)
