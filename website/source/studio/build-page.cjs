const fs=require('node:fs');
const path=require('node:path');
const esbuild=require('esbuild');
for (const loader of ['css','js']) {
  const base=path.join(__dirname,'../../site/assets',loader,'lumisign-control');
  const source=fs.readFileSync(base+'.'+loader,'utf8');
  fs.writeFileSync(base+'.min.'+loader,esbuild.transformSync(source,{loader,minify:true}).code);
}

