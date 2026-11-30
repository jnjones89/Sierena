import asyncio, json, sys, os, subprocess
from playwright.async_api import async_playwright
PLAN = json.load(open('/home/claude/build/plan.json'))
H = 'file:///home/claude/build/html/'
FPS = 30
SEEK = "t=>{document.getAnimations().forEach(a=>{a.pause();a.currentTime=t})}"

async def stills(pg, vids):
    os.makedirs('/home/claude/build/stills', exist_ok=True)
    for v in vids:
        for name, dur in PLAN[v]:
            await pg.goto(H + name + '.html'); await pg.evaluate('document.fonts.ready')
            await pg.evaluate(SEEK, (dur - 0.6) * 1000)
            await pg.screenshot(path=f'/home/claude/build/stills/{name}.jpg', type='jpeg', quality=85)

async def video(pg, vids):
    os.makedirs('/home/claude/build/parts', exist_ok=True)
    for v in vids:
        for name, dur in PLAN[v]:
            out = f'/home/claude/build/parts/{name}.mp4'
            if os.path.exists(out) and '--force' not in sys.argv: continue
            await pg.goto(H + name + '.html'); await pg.evaluate('document.fonts.ready')
            n = round(dur * FPS)
            ff = subprocess.Popen(['ffmpeg', '-v', 'error', '-y', '-f', 'image2pipe', '-framerate', str(FPS), '-c:v', 'mjpeg', '-i', '-',
                                   '-c:v', 'libx264', '-crf', '18', '-preset', 'veryfast', '-pix_fmt', 'yuv420p', '-r', str(FPS),
                                   '-frames:v', str(n), out + '.tmp.mp4'], stdin=subprocess.PIPE)
            for i in range(n):
                await pg.evaluate(SEEK, i * 1000 / FPS)
                ff.stdin.write(await pg.screenshot(type='jpeg', quality=92))
            ff.stdin.close(); ff.wait()
            if ff.returncode == 0: os.replace(out + '.tmp.mp4', out)
            print(name, n, 'frames', flush=True)

async def main():
    mode, vids = sys.argv[1], [a for a in sys.argv[2:] if not a.startswith('--')] or list(PLAN)
    async with async_playwright() as p:
        b = await p.chromium.launch()
        pg = await b.new_page(viewport={'width': 1280, 'height': 720})
        await (stills if mode == 'still' else video)(pg, vids)
        await b.close()
asyncio.run(main())
