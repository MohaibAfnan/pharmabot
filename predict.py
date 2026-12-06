# predict.py (Clean Version for New Model)
import sys
import json
import os
import numpy as np

# Suppress logs
os.environ['TF_CPP_MIN_LOG_LEVEL'] = '3'

import tensorflow as tf
from tensorflow.keras.models import load_model
from tensorflow.keras.preprocessing import image

MODEL_PATH = 'pharmacy_model.keras'
LABELS_PATH = 'labels.txt' 

# Load Labels
try:
    with open(LABELS_PATH, 'r') as f:
        class_names = [line.strip() for line in f.readlines()]
except Exception as e:
    print(json.dumps({'error': 'labels.txt missing'}))
    sys.exit(1)

# Load Model
try:
    model = load_model(MODEL_PATH)
except Exception as e:
    print(json.dumps({'error': f'Model failed: {str(e)}'}))
    sys.exit(1)

def predict_medicine(img_path):
    try:
        img = image.load_img(img_path, target_size=(224, 224))
        img_array = image.img_to_array(img)
        img_array = np.expand_dims(img_array, axis=0)
        img_array /= 255.0  

        predictions = model.predict(img_array, verbose=0)
        idx = np.argmax(predictions)
        confidence = float(np.max(predictions))
        
        return {
            'status': 'success',
            'medicine': class_names[idx],
            'confidence': f"{confidence:.2f}",
            'class_id': int(idx)
        }
    except Exception as e:
        return {'status': 'error', 'message': str(e)}

if __name__ == "__main__":
    if len(sys.argv) < 2:
        print(json.dumps({'status': 'ready'}))
    else:
        print(json.dumps(predict_medicine(sys.argv[1])))