from pathlib import Path
import json,re,struct
here=Path(__file__).parent
files=list((here/'site').rglob('*'))+[here/'page.php']
for f in files:
    if f.suffix in ('.js','.css','.json','.php'):
        text=f.read_text('utf8')
        assert not re.search(r'lumigrid|cube[\s-]*led[\s-]*digi',text,re.I), f
        if f.suffix=='.json':
            json.loads(text)
assets=here/'site/assets/lumisign-control'
for model,n in [('M1B',3),('RevE',4),('R10',6),('R2',3)]:
    data=(assets/(model+'.glb')).read_bytes()
    magic,version,length,size=struct.unpack_from('<4sIII',data)
    assert (magic,version,length)==(b'glTF',2,len(data))
    gltf=json.loads(data[20:20+size])
    nodes={o.get('name') for o in gltf['nodes']}
    assert all(f'Layer-{model}-{i}' in nodes for i in range(1,n+1))
    if model.startswith('R') and model!='RevE':
        assert 'Control-Left' in nodes and 'Control-0' in nodes
for f in ['Compact','LumiSign-Control','R2','R10','M1B','Boards','Exploded','storefront']:
    assert (assets/(f+'.webp')).read_bytes()[8:12]==b'WEBP'
content=json.loads((here/'site/data/pages/lumisign-control.json').read_text('utf8'))
for lang in ['en','sv','de','lv','nl','ru']:
    assert content['head']['title'][lang]=='LumiSign Control'
    for k in ['expandSign','outputsTab','remoteTab','effectsTab']:
        assert content['storefront'][k][lang]
print('Checked all six languages, the web module and four models.')

