FROM python:3.11-slim-bookworm@sha256:2333bd330d12de02514770b3585cad313644316047cdee24a7acfdece6de6efb

ARG MODEL_ID=intfloat/multilingual-e5-small
ARG MODEL_REVISION=fd1525a9fd15316a2d503bf26ab031a61d056e98

ENV PYTHONDONTWRITEBYTECODE=1 \
    PYTHONUNBUFFERED=1 \
    PIP_DISABLE_PIP_VERSION_CHECK=1 \
    MODEL_ID=${MODEL_ID} \
    MODEL_REVISION=${MODEL_REVISION} \
    MODEL_DIR=/models/multilingual-e5-small \
    MODEL_DIMENSION=384 \
    MODEL_MAX_TOKENS=512 \
    HF_HUB_DISABLE_TELEMETRY=1 \
    HF_HUB_OFFLINE=1 \
    TRANSFORMERS_OFFLINE=1 \
    TOKENIZERS_PARALLELISM=false \
    OMP_NUM_THREADS=2 \
    MKL_NUM_THREADS=2 \
    TORCH_NUM_THREADS=2

WORKDIR /app

COPY requirements.txt /app/requirements.txt
RUN pip install --no-cache-dir --index-url https://download.pytorch.org/whl/cpu torch==2.7.1 \
    && pip install --no-cache-dir -r /app/requirements.txt

COPY download_model.py /app/download_model.py
RUN HF_HUB_OFFLINE=0 TRANSFORMERS_OFFLINE=0 python /app/download_model.py

COPY app.py /app/app.py

RUN groupadd --system embedding \
    && useradd --system --gid embedding --home-dir /app embedding \
    && chown -R embedding:embedding /app /models

USER embedding

EXPOSE 8000

HEALTHCHECK --interval=15s --timeout=5s --start-period=90s --retries=5 \
    CMD python -c "import urllib.request; urllib.request.urlopen('http://127.0.0.1:8000/health', timeout=3)" || exit 1

CMD ["uvicorn", "app:app", "--host", "0.0.0.0", "--port", "8000", "--workers", "1", "--no-access-log"]
