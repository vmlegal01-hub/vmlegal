# VM Legal en WordPress

Tema a la medida (`tema/vmlegal`) con el mismo diseño del sitio estático. Los
contenidos se editan en el panel; cada colección tiene su menú.

## Armar el paquete

```sh
./construir.sh        # genera paquete/vmlegal-tema.zip (tema + contenido inicial)
```

Probar en local (WordPress con SQLite, sin MySQL):

```sh
cd sitio && php -S localhost:4200 ../tools/router.php
```

## Instalar en el hosting nuevo

1. En el hosting: instalar WordPress con el instalador de un clic, en español.
   El usuario administrador y su contraseña los crea quien abre la cuenta.
2. Plugins → Añadir nuevo: instalar y activar **Advanced Custom Fields**,
   **Contact Form 7**, **Flamingo** y **WP Mail SMTP**.
3. Apariencia → Temas → Añadir nuevo → Subir tema: `paquete/vmlegal-tema.zip`. Activarlo.
4. Ajustes → Enlaces permanentes: elegir **Nombre de la entrada** y guardar.
5. Herramientas → **Importar VM Legal** → Importar contenido.
6. WP Mail SMTP: configurar el envío (Microsoft 365 de info@vmlegal.com.co, o Resend).
   La contraseña o la clave las escribe el cliente.
7. Usuarios → Añadir nuevo: cuenta del cliente con rol **Editor**
   (ve contenidos, mensajes y el aviso; no ve plugins ni ajustes técnicos).
8. Probar los dos formularios y cambiar los DNS de vmlegal.com.co al hosting
   (conservar MX, SPF y el TXT `MS=` de Microsoft 365).

## Dónde se edita cada cosa

| Contenido | Menú del panel |
|---|---|
| Texto principal y tarjetas del inicio | Portada |
| Perfiles, fotos, áreas de práctica | Equipo |
| Circulares (PDF) | Circulares |
| Logos de clientes y carrusel | Clientes (casilla "Mostrar en el carrusel") |
| Testimonios | Testimonios |
| Demandas de nulidad | Demandas de nulidad |
| Operaciones de M&A | Operaciones (M&A) |
| Responsabilidad social | Responsabilidad social |
| Afiliaciones | Afiliaciones |
| Mensajes de los formularios | Flamingo → Mensajes recibidos |
| Formularios (campos, correo de destino) | Contacto |
| Aviso emergente | Apariencia → Personalizar → Aviso emergente |
| Textos fijos de cada página | Páginas (bloque HTML) |

`/data/<colección>.json` entrega los contenidos con la misma forma que leía el
sitio estático, por eso los scripts (`assets/js`) son los mismos en ambos.
