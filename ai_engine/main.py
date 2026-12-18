from fastapi import FastAPI
app = FastAPI(title='NAYAK AI Social', version='26.12.18')
@app.get('/health')
def health():
    return {'status': 'ok', 'version': '26.12.18', 'publishing_enabled': False}
