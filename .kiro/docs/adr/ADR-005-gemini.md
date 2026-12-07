# ADR-005: Uso de API Gemini para extracción de afirmaciones

Estado: Aceptado

## Contexto
El sistema necesita analizar fragmentos de texto proporcionados
por el usuario y extraer afirmaciones estructuradas en JSON.
Esta es la única integración externa del sistema y la más
sensible a fallos (latencia, disponibilidad, cambios de API
y posibles costes de uso).

## Decisión
Utilizar la API de Google Gemini como motor de extracción
y análisis de texto.

## Alternativas descartadas
- Extracción basada en reglas (regex + NLP local): más
  predecible y sin dependencia externa, pero no escala
  para textos variados en español con estructuras
  organizacionales complejas.
- OpenAI GPT: capacidad similar, pero la API de Gemini
  ofrece una capa gratuita adecuada para el volumen del PMV.
- Modelos locales (Ollama, LLaMA): eliminan la dependencia
  externa pero requieren hardware significativo y configuración
  fuera del alcance del PMV.

## Consecuencia
El sistema depende de la disponibilidad de la API Gemini
para la función de extracción (RF-09). Para gestionar esta
dependencia:
- Cuando la API no esté disponible, el ExtractorService
  devuelve un error controlado y el usuario puede registrar
  afirmaciones manualmente.
- Las propuestas generadas por Gemini siempre pasan por
  revisión del usuario antes de guardarse; ninguna se
  persiste de forma automática.
- La clave de API se almacena en variables de entorno,
  no en el código fuente.
- Si la API cambia su contrato de respuesta, el único
  punto de ajuste es ExtractorService.
