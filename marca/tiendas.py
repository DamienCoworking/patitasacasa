# Genera la carpeta imagesapps: logos de 1024 y capturas para App Store y Google Play
import os,subprocess,base64,sys
from make_logo import *
import assets
from playwright.sync_api import sync_playwright
OUT=sys.argv[1] if len(sys.argv)>1 else '../imagesapps'; CAP=sys.argv[2] if len(sys.argv)>2 else '/tmp/cap'; IMG=assets.O
M=lambda *p: (os.makedirs(os.path.join(OUT,*p[:-1]),exist_ok=True), os.path.join(OUT,*p))[1]
def png(svg,dest,w,h=None,opaco=None):
    open('/tmp/t.svg','w').write(svg); a=['rsvg-convert','-w',str(w)]+(['-h',str(h)] if h else [])+['/tmp/t.svg','-o',dest]; subprocess.run(a,check=True)
    if opaco: subprocess.run(['convert',dest,'-background',opaco,'-alpha','remove','-alpha','off','-define','png:color-type=2',dest],check=True)
S='<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 1024 1024">'
logo=full(); cuerpo=logo[logo.index('>')+1:logo.rindex('</svg>')]
centrado=lambda k,f='': S+f+f'<g transform="translate({512-500*k} {512-500*k}) scale({k})">{cuerpo}</g></svg>'
png(centrado(1.04),M('logos','logo-1024-transparente.png'),1024)
png(centrado(.94,'<rect width="1024" height="1024" fill="#fff"/>'),M('logos','logo-1024-fondo-blanco.png'),1024,opaco='#ffffff')
png(centrado(.9,f'<rect width="1024" height="1024" fill="{SKY}"/>'),M('logos','logo-1024-fondo-crema.png'),1024,opaco=SKY)
png(centrado(.9,f'<rect width="1024" height="1024" fill="{INK}"/>'),M('logos','logo-1024-fondo-marron.png'),1024,opaco=INK)
trio=bird(268,-92,.94)+cat(420,0,1)+dog(150,0,1.02)
png(S+f'<g transform="translate(66 640) scale(1.6)">{trio}</g></svg>',M('logos','mascotas-1024-transparente.png'),1024)
t1,_=text('Patitas a Casa',512,560,172,INK); t2,_=text('Cáceres',512,690,96,RING,track=8)
png(S+t1+t2+'</svg>',M('logos','nombre-1024-transparente.png'),1024)
t1,_=text('Patitas a Casa',512,560,172,'#fff'); t2,_=text('Cáceres',512,690,96,'#F3D9A4',track=8)
png(S+t1+t2+'</svg>',M('logos','nombre-1024-blanco-transparente.png'),1024)
open(M('logos','logo.svg'),'w').write(logo)
ic=assets.icon2(0.02,0)
png(ic,M('app-store-apple','icono-1024.png'),1024,opaco=SKY)
for n in (512,1024):
    f=M('play-store-google',f'icono-{n}.png'); png(ic,f,n); subprocess.run(['convert',f,'-alpha','on','PNG32:'+f],check=True)  # Google pide PNG de 32 bits
# icono adaptable de Android: fondo y figura por separado (la figura, dentro de la zona segura)
fondo=f'<rect width="512" height="512" fill="{SKY}"/><path fill="{STONE2}" d="M0 236h512v150H0z"/>'+''.join(f'<path fill="{STONE2}" d="M{x} 237v-30h34v30z"/>' for x in range(-14,520,62))+f'<rect y="330" width="512" height="190" fill="{INK}"/>'
S5='<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">'
png(S5+fondo+'</svg>',M('play-store-google','icono-adaptable-fondo-1024.png'),1024,opaco=SKY)
png(S5+f'<g transform="translate(256 332) scale(.62)">{bird(8,-146,1.02)}{cat(118,0,1.08)}{dog(-104,0,1.12)}</g></svg>',M('play-store-google','icono-adaptable-figura-1024.png'),1024)
huella=lambda c: f'<g fill="{c}"><path d="M256 250c58 0 112 62 112 112 0 36-28 54-60 54-20 0-34-9-52-9s-32 9-52 9c-32 0-60-18-60-54 0-50 54-112 112-112z"/><ellipse cx="136" cy="246" rx="36" ry="50" transform="rotate(-24 136 246)"/><ellipse cx="210" cy="160" rx="37" ry="54" transform="rotate(-8 210 160)"/><ellipse cx="302" cy="160" rx="37" ry="54" transform="rotate(8 302 160)"/><ellipse cx="376" cy="246" rx="36" ry="50" transform="rotate(24 376 246)"/></g>'
png(S5+huella('#fff')+'</svg>',M('play-store-google','icono-notificaciones-blanco-1024.png'),1024)
png(S5+f'<g transform="translate(97 97) scale(.62)">{huella("#000")}</g></svg>',M('play-store-google','icono-monocromo-1024.png'),1024)
png(f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 2732 2732"><rect width="2732" height="2732" fill="{SKY}"/><g transform="translate(866 866)">{cuerpo}</g></svg>',M('pantalla-de-inicio','splash-2732x2732.png'),2732,opaco=SKY)
# gráfico destacado de Google Play
ciu=open(IMG+'ciudad.svg').read(); ciu=ciu[ciu.index('>')+1:-6]
t,_=text('Patitas a Casa',512,128,118,INK); u,_=text('Mascotas perdidas y en adopción en Cáceres',512,182,42,'#8A5714')
png(f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1024 500"><rect width="1024" height="500" fill="{SKY}"/><g transform="translate(296 88) scale(.56)">{ciu}</g><rect y="428" width="1024" height="72" fill="{INK}"/>{bird(506,345,.72)}{cat(594,430,.76)}{dog(418,430,.8)}{t}{u}</svg>',M('play-store-google','grafico-destacado-1024x500.png'),1024,opaco=SKY)

P=[('inicio','Se ha perdido.<br>Vamos a encontrarlo.',1),('foto','Haz la foto<br>donde lo has visto',0),('calles','Escribe la calle<br>y elígela en la lista',1),('mapa','Todos los avisos,<br>en el mapa',0),('pistas','Sigue cada pista<br>que deja la gente',1),('refugios','El refugio más cercano,<br>a una llamada',0),('adoptar','Y muchos todavía<br>buscan casa',1)]
JUEGOS=[(('app-store-apple','iphone-6.3-pulgadas_1206x2622'),1206,2622,'tel'),(('app-store-apple','iphone-6.9-pulgadas_1320x2868'),1320,2868,'tel'),(('app-store-apple','ipad-13-pulgadas_2064x2752'),2064,2752,'tab'),(('play-store-google','movil_1080x1920'),1080,1920,'tel'),(('play-store-google','tablet-7-pulgadas_1350x2400'),1350,2400,'tab'),(('play-store-google','tablet-10-pulgadas_1800x3200'),1800,3200,'tab')]
b64=lambda f,t: f'data:{t};base64,'+base64.b64encode(open(f,'rb').read()).decode()
F=b64('bubblegum-sans-latin-400-normal.woff2','font/woff2')
CI=b64(IMG+'ciudad.svg','image/svg+xml')
def html(W,H,cl,tit,claro):
    r=H/W; movil=cl.startswith('tel'); ancho=(.8 if r>2 else .74) if movil else (.8 if r<1.5 else .86)
    alto_cap=(844/390 if movil else 1093/820)*ancho*W
    arriba=(.40 if r>2 else .335)*W if movil else (.275 if r<1.5 else .34)*W
    if not movil and r>1.5: arriba=max(arriba,(H-alto_cap)*.62)
    bg,tx=(SKY,INK) if claro else (INK,'#fff')
    ts=(.098 if movil else .078)*W
    ciudad=f'<img class="ci" src="{CI}">' if claro else ''
    return f'''<style>@font-face{{font-family:R;src:url({F})}}*{{margin:0;box-sizing:border-box}}body{{width:{W}px;height:{H}px;background:{bg};overflow:hidden;position:relative}}
h1{{position:absolute;left:0;right:0;top:0;height:{arriba:.0f}px;display:grid;place-items:center;text-align:center;font:400 {ts:.0f}px/1.08 R;color:{tx};padding-top:{.02*W:.0f}px}}
.ci{{position:absolute;left:50%;bottom:0;height:{.42*W:.0f}px;transform:translateX(-50%);width:{2.6*W:.0f}px;object-fit:cover}}
.m{{position:absolute;left:50%;top:{arriba:.0f}px;width:{ancho*W:.0f}px;transform:translateX(-50%);border:{.014*W:.0f}px solid #26170d;border-radius:{(.085 if movil else .04)*W:.0f}px;overflow:hidden;background:#26170d;box-shadow:0 {.02*W:.0f}px {.06*W:.0f}px rgba(38,23,13,.35)}}.m img{{display:block;width:100%;border-radius:{(.07 if movil else .027)*W:.0f}px}}</style>{ciudad}<h1><span>{tit}</span></h1><div class="m"><img src="{b64(f'{CAP}/{cl}.png','image/png')}"></div>'''
with sync_playwright() as p:
    b=p.chromium.launch(executable_path='/usr/bin/google-chrome',args=['--no-sandbox'])
    for d,W,H,k in JUEGOS:
        pg=b.new_page(viewport={'width':W,'height':H})
        for i,(c,t,cl) in enumerate(P,1):
            pg.set_content(html(W,H,f'{k}-{c}',t,cl)); pg.evaluate('document.fonts.ready'); pg.wait_for_timeout(120)
            pg.screenshot(path=M(*d,f'{i}-{c}.jpg'),type='jpeg',quality=92)
        pg.close()
    b.close()
