# Aceptaciones de compra (local_slxdconsent)

[English](README.md)

Plugin local de Moodle que guarda la prueba de lo que acepta quien compra un curso antes de pagar: los términos y
condiciones y, al ser contenido digital, que quiere empezar ya y que al hacerlo pierde el derecho de desistimiento.

Guarda quién, qué, cuándo y el texto exacto. No las dibuja: lo hace la página que cobra (un tema u otro plugin).

## Requisitos

Moodle 4.5 a 5.3.

## Instalación

Copia el plugin en `local/slxdconsent` y entra en Administración del sitio > Notificaciones. No se pide nada hasta que
se activa uno de los dos ajustes.

## Ajustes

Administración del sitio > Plugins > Plugins locales > Aceptaciones de compra.

- **Términos y condiciones**: dirección de los términos. Vacío, no se piden.
- **Derecho de desistimiento**: si se pide la segunda casilla.

Los textos son cadenas de idioma (`statement_terms`, `statement_withdrawal`) y se pueden personalizar.

## Para la página que cobra

1. Muestra `\local_slxdconsent\consent::statements()`: `name`, `text` (HTML) y `checkbox` de cada una: una
   casilla sin marcar si es verdadero; si no, una frase junto al botón que paga.
2. Antes de pagar, llama al servicio web `local_slxdconsent_record` (AJAX) con `component`, `paymentarea`, `itemid` (los
   del pago) y `accepted` (los nombres). Falla si no se aceptan todas. El texto que se guarda es el del servidor, no el
   del navegador.
3. Para confirmarlo por correo con la matrícula hecha: `consent::get_for_enrolment($userid, $courseid)`.

## Los registros

Administración del sitio > Informes > Aceptaciones de compra: lista y descarga. Permiso `local/slxdconsent:view`
(gestores). Se exportan y se borran con los datos de la persona (API de privacidad de Moodle).

## Licencia

GNU GPL v3 o posterior. © 2026 Studio LXD
