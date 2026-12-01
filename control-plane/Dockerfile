FROM python:3.12-slim

RUN pip install --no-cache-dir docker==7.1.0
WORKDIR /app
COPY app.py /app/app.py
EXPOSE 8080
CMD ["python","app.py"]
