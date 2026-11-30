import { cpSync, mkdirSync } from 'node:fs';
mkdirSync('public/vendor/bootstrap', {recursive:true});
mkdirSync('public/vendor/bootstrap-icons', {recursive:true});
for (const [source,target] of [
 ['node_modules/bootstrap/dist/css/bootstrap.min.css','public/vendor/bootstrap/bootstrap.min.css'],
 ['node_modules/bootstrap/dist/js/bootstrap.bundle.min.js','public/vendor/bootstrap/bootstrap.bundle.min.js'],
 ['node_modules/bootstrap/LICENSE','public/vendor/bootstrap/LICENSE'],
 ['node_modules/bootstrap-icons/font/bootstrap-icons.min.css','public/vendor/bootstrap-icons/bootstrap-icons.min.css'],
 ['node_modules/bootstrap-icons/font/fonts','public/vendor/bootstrap-icons/fonts'],
 ['node_modules/bootstrap-icons/LICENSE','public/vendor/bootstrap-icons/LICENSE']
]) cpSync(source,target,{recursive:true});
console.log('Bootstrap e iconos preparados para servir localmente.');
