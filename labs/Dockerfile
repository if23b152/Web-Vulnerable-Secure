# Übungs-Lab mit ABSICHTLICH verwundbaren Seiten.
# Nur lokal betreiben (Port ist in docker-compose.yml an 127.0.0.1 gebunden), nie öffentlich.
FROM php:8.2-apache

# Lab-Daten (SQLite mit zufälligen Flags) liegen außerhalb des Webroots
# und werden bei jedem neuen Container neu erzeugt.
RUN mkdir -p /var/lab && chown www-data:www-data /var/lab && chmod 700 /var/lab

COPY public/ /var/www/html/
