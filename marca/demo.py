# Fotos ilustradas para pruebas y capturas de las tiendas (no son animales reales)
from make_logo import *
from assets import rabbit, turtle
import subprocess,re
def rec(s,m):
    for a,b in m.items(): s=s.replace(a,b)
    return s
def fondo(k):
    f={'parque':'<rect width="900" height="900" fill="#bfe3f0"/><circle cx="720" cy="170" r="70" fill="#fff3c4"/><path fill="#8fc47e" d="M0 520c200-90 420-60 900-20v400H0z"/><path fill="#75b064" d="M0 660c300-70 600 10 900-30v270H0z"/><g fill="#5d9a52"><circle cx="130" cy="420" r="110"/><circle cx="230" cy="450" r="80"/></g><rect x="140" y="500" width="26" height="90" fill="#7a5230"/>',
    'calle':f'<rect width="900" height="900" fill="{SKY}"/><g transform="translate(-60 110) scale(1.05)">{scene(612).replace(f"<rect x=\"20\" y=\"20\" width=\"960\" height=\"592\" fill=\"{SKY}\"/>","")}</g><rect y="740" width="900" height="160" fill="#d8c3a5"/><path stroke="#c2a988" stroke-width="6" d="M0 800h900M0 856h900M120 740v60M330 740v60M560 740v60M780 740v60M220 800v56M450 800v56M690 800v56"/>',
    'casa':'<rect width="900" height="900" fill="#f6dcc0"/><rect y="640" width="900" height="260" fill="#b98955"/><path stroke="#a2753f" stroke-width="6" d="M0 720h900M0 800h900"/><rect x="80" y="110" width="250" height="300" rx="8" fill="#fff"/><rect x="98" y="128" width="214" height="264" fill="#bfe3f0"/><path stroke="#fff" stroke-width="12" d="M205 128v264M98 260h214"/><rect x="540" y="430" width="330" height="240" rx="50" fill="#c86f5a"/>',
    'noche':'<rect width="900" height="900" fill="#2f3f5c"/><circle cx="690" cy="170" r="66" fill="#fbeec1"/><path fill="#22304a" d="M0 520h150V330h160v190h120v-90h210v90h260v380H0z"/><g fill="#ffd95a"><rect x="190" y="380" width="30" height="42"/><rect x="250" y="450" width="30" height="42"/><rect x="480" y="470" width="30" height="42"/></g><rect y="700" width="900" height="200" fill="#4b5366"/>'}
    return f[k]
D={'#FBEBD2':None}
def perro(c,p1,p2,**k): return rec(dog(450,850,3.1,True,),{'#FBEBD2':c,'#7A4A20':p1,'#5E3614':p2})
def gato(g,d,w='#fff',o='#F4D35E',pw=None): return rec(cat(450,850,3.4,True),{'#59636E':g,'#3D454E':d,'#F4D35E':o,'#6C7782':pw or g})
def paj(b,h,al): return rec(bird(430,760,4.2),{'#7CC4E4':b,'#FFD95A':h,'#2E7FA8':al})
L={'luna':('parque',perro('#FBEBD2','#7A4A20','#5E3614')),'trufa':('calle',perro('#4a3527','#2f2119','#241813')),'canela':('casa',perro('#d9a05f','#c08242','#a96d31')),'nieve':('parque',perro('#ffffff','#f1ece4','#e2d8c9')),'rocky':('noche',perro('#e9e2d8','#4b4b4f','#333338')),
 'simba':('casa',gato('#e0913f','#b96a1f',pw='#eda85f')),'sombra':('noche',gato('#3a3a40','#1f1f24',pw='#4c4c54',o='#b6e07a')),'misi':('calle',gato('#59636E','#3D454E',pw='#6C7782')),'copo':('casa',gato('#f7f3ec','#e0d3c0',pw='#fff',o='#8ecbe6')),
 'kiwi':('casa',paj('#8ccf6e','#ffe36b','#4f9a48')),'cielo':('parque',paj('#7CC4E4','#FFD95A','#2E7FA8')),'nube':('parque',rabbit(450,870,3.3))}
import sys
for n,(f,a) in L.items():
    open(f'/tmp/demo/{n}.svg','w').write(f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 900 900">{fondo(f)}{a}</svg>')
    subprocess.run(['rsvg-convert','-w','1200',f'/tmp/demo/{n}.svg','-o',f'/tmp/demo/{n}.png'],check=True); subprocess.run(['convert',f'/tmp/demo/{n}.png','-quality','88',f'/tmp/demo/{n}.jpg'],check=True)
