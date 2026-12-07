#!/bin/sh
# Arma el tema de WordPress a partir del sitio estático:
#  1. copia el diseño (assets) dentro del tema,
#  2. copia el contenido inicial (páginas, datos y archivos) para el importador,
#  3. deja el tema enlazado en el WordPress local y genera el .zip para el hosting.
set -e
cd "$(dirname "$0")"
python3 ../scripts/unir_datos.py >/dev/null
T=tema/vmlegal
rsync -a --delete --exclude 'css/wordpress.css' ../assets/ $T/assets/
rm -rf $T/contenido-inicial && mkdir -p $T/contenido-inicial/data
cp ../*.html $T/contenido-inicial/
cp ../data/*.json $T/contenido-inicial/data/
rsync -a ../uploads/ $T/contenido-inicial/uploads/
[ -e sitio/wp-content/themes/vmlegal ] || ln -s "$(pwd)/$T" sitio/wp-content/themes/vmlegal
mkdir -p paquete && rm -f paquete/vmlegal-tema.zip
(cd tema && zip -qr ../paquete/vmlegal-tema.zip vmlegal -x '*.DS_Store')
echo "Tema listo: paquete/vmlegal-tema.zip ($(du -h paquete/vmlegal-tema.zip | cut -f1))"
