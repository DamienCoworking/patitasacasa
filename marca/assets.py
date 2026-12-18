from make_logo import *
import subprocess,os
O='/home/claude/patitasacasa/public/assets/img/'; os.makedirs(O,exist_ok=True)
def rabbit(tx=0,ty=0,sc=1):
    s=f'<g transform="translate({tx} {ty}) scale({sc})">'
    s+='<path fill="#C9A585" d="M-52-120c-22-50-20-104 4-108 24-3 40 46 38 100zM52-120c22-50 20-104-4-108-24-3-40 46-38 100z"/><path fill="#E9A7B6" d="M-42-130c-12-36-12-76-1-78 12-1 20 38 18 74zM42-130c12-36 12-76 1-78-12-1-20 38-18 74z"/>'
    s+='<path fill="#C9A585" d="M0-158c56 0 88 34 88 80C88-30 52-4 0-4s-88-26-88-74c0-46 32-80 88-80z"/><path fill="#fff" d="M0-66c14-8 44 0 44 26C44-14 24-4 0-4s-44-10-44-36c0-26 30-34 44-26z"/>'
    s+='<circle cx="-42" cy="-86" r="13" fill="#3A2414"/><circle cx="42" cy="-86" r="13" fill="#3A2414"/><circle cx="-38" cy="-91" r="4.5" fill="#fff"/><circle cx="46" cy="-91" r="4.5" fill="#fff"/><path fill="#E58A9B" d="M-10-60h20c3 0 3 3 2 5L3-45a4 4 0 0 1-6 0l-9-10c-1-2-1-5 2-5z"/><path fill="none" stroke="#3A2414" stroke-width="4.5" stroke-linecap="round" d="M0-43v7M0-36c-3 8-16 8-20 1M0-36c3 8 16 8 20 1"/>'
    return s+'</g>'
def turtle(tx=0,ty=0,sc=1):
    s=f'<g transform="translate({tx} {ty}) scale({sc})">'
    s+='<path fill="#8A5714" d="M-110-30c0-62 50-104 110-104S110-92 110-30z"/><path fill="#B5802F" d="M-34-122h68l22 46-22 40h-68l-22-40zM-104-52l34-24 20 40h-58zM104-52l-34-24-20 40h58z"/>'
    s+='<path fill="#6FA85C" d="M0-96c42 0 64 24 64 52C64-16 38-2 0-2s-64-14-64-42c0-28 22-52 64-52z"/><circle cx="-26" cy="-52" r="11" fill="#262B31"/><circle cx="26" cy="-52" r="11" fill="#262B31"/><circle cx="-22" cy="-56" r="4" fill="#fff"/><circle cx="30" cy="-56" r="4" fill="#fff"/><path fill="none" stroke="#262B31" stroke-width="5" stroke-linecap="round" d="M-16-26c8 8 24 8 32 0"/>'
    return s+'</g>'
def svg(w,h,body,vb=None): return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{vb or f"0 0 {w} {h}"}">{body}</svg>'
def save(n,s): open(O+n,'w').write(s)
save('logo.svg',full())
# caras para elegir especie
save('e-perro.svg',svg(280,220,dog(140,210,1,False)))
save('e-gato.svg',svg(240,220,cat(120,210,1.06,False)))
save('e-pajaro.svg',svg(200,200,bird(88,168,1.12)))
save('e-conejo.svg',svg(240,250,rabbit(120,244,1)))
save('e-otro.svg',svg(250,170,turtle(125,152,1)))
# el trío asomado (para la portada)
trio=bird(268,-92,.94)+cat(420,0,1)+dog(150,0,1.02)
save('trio.svg',f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -236 560 268">{trio}</svg>')
# la ciudad, ancha y sin círculo, en tonos suaves para ir detrás del texto
def city():
    s=scene(612)
    return s
panor=city().replace(f'<rect x="20" y="20" width="960" height="592" fill="{SKY}"/>','')
i=panor.index(f'<path fill="{STONE}" d="M230')
panor=panor[i:]
ext=f'<path fill="{STONE}" d="M955 612V380h700v232z"/>'+merlons(970,1640,380)+f'<path fill="{PALE}" d="M955 462h690v30H955z"/><path fill="{DEEP}" d="'+''.join(f'M{x} 466h112v22H{x}z' for x in (966,1090,1214,1338,1462))+'"/>'
def arc3(x): 
    return f'<path fill="{PALE}" d="{arch(x,82,544,612,0)}{arch(x+74,82,536,612,0)}{arch(x+148,82,544,612,0)}"/><path fill="{DEEP}" d="{arch(x+10,60,556,600,0)}{arch(x+84,62,548,612,0)}{arch(x+160,60,556,600,0)}"/>'
ext+=arc3(1000)+arc3(1290)
ext+=f'<path fill="{STONE}" d="M-700 612V440H60v172z"/>'+merlons(-690,40,440)+arc3(-340)+arc3(-640)
save('ciudad.svg',f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="-660 236 2260 376" preserveAspectRatio="xMidYMax slice">{ext}{panor}</svg>')
# icono de la aplicación: los tres asomados a la muralla
def icon(pad=0,r=0):
    b=f'<rect width="512" height="512" rx="{r}" fill="{SKY}"/><g transform="translate(256 {372-pad*.2}) scale({1-pad/256*.9})">'
    b+=f'<path fill="{STONE}" d="M-600-96H600V-40H-600z"/>'+''.join(f'<path fill="{STONE}" d="M{x}-97v-30h34v30z"/>' for x in range(-590,600,62))
    b+=bird(6,-138,.95)+cat(112,0,1.02)+dog(-98,0,1.08,True).replace('',"",0)
    b+='</g>'
    y=372-pad*.2
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><defs><clipPath id="r"><rect width="512" height="512" rx="{r}"/></clipPath></defs><g clip-path="url(#r)">'+b.replace('</g>',f'',0)+'</g></svg>'
def icon2(pad=0,r=0):
    k=1-pad
    body=f'<rect width="512" height="512" fill="{SKY}"/><g transform="translate(256 {256+128*k}) scale({k})">'
    body+=f'<path fill="{STONE2}" d="M-600-150H600V0H-600z"/>'+''.join(f'<path fill="{STONE2}" d="M{x}-149v-34h40v34z"/>' for x in range(-620,600,72))
    body+=f'<path fill="{INK}" d="M-600-2H600V600H-600z"/>'
    body+=bird(8,-146,1.02)+cat(118,0,1.08)+dog(-104,0,1.12)+'</g>'
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><defs><clipPath id="r"><rect width="512" height="512" rx="{r}"/></clipPath></defs><g clip-path="url(#r)">{body}</g></svg>'
save('icono.svg',icon2(0,112))
open('/tmp/mask.svg','w').write(icon2(.2,0)); open('/tmp/sq.svg','w').write(icon2(0.02,0))
open('/tmp/fav.svg','w').write(svg(256,256,f'<rect width="256" height="256" rx="56" fill="{RING}"/>'+dog(128,236,.98,False)))
for n,src,w in [('icono-192.png',O+'icono.svg',192),('icono-512.png',O+'icono.svg',512),('icono-mascara.png','/tmp/mask.svg',512),('apple-touch-icon.png','/tmp/sq.svg',180),('favicon-32.png','/tmp/fav.svg',64)]:
    subprocess.run(['rsvg-convert','-w',str(w),src,'-o',O+n],check=True)
# sin foto
save('sin-foto.svg',svg(400,400,f'<rect width="400" height="400" fill="{SKY}"/><g opacity=".5">{cat(268,300,.72)}{dog(140,300,.8)}</g>'))
# imagen para compartir 1200x630
t,_=text('Patitas a Casa',600,210,150,INK); t2,_=text('Mascotas perdidas y en adopción en Cáceres',600,285,52,'#8A5714')
city=open(O+'ciudad.svg').read(); inner=city[city.index('>')+1:-6]
og=f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 630"><rect width="1200" height="630" fill="{SKY}"/><g transform="translate(395 182) scale(.6)">{inner}</g><rect y="549" width="1200" height="90" fill="{INK}"/>{bird(590,440,.9)}{cat(700,549,.95)}{dog(480,549,.98)}{t}{t2}</svg>'
open('/tmp/og.svg','w').write(og); subprocess.run(['rsvg-convert','-w','1200','/tmp/og.svg','-o','/tmp/og.png'],check=True); subprocess.run(['convert','/tmp/og.png','-quality','86',O+'compartir.jpg'],check=True)
