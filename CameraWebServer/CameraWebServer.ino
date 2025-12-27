#include "esp_camera.h"
#include "WiFi.h"
#include "HTTPClient.h"
#include "FS.h"
#include "SD_MMC.h"
#include "Base64.h"
#include <WiFiManager.h>
#include <ArduinoWebsockets.h>

// Selecciona el modelo de la cámara
#define CAMERA_MODEL_AI_THINKER
#include "camera_pins.h"

// Credenciales WiFi

const char* photoPrefix = "/foto_"; // Prefijo para el nombre de los archivos de fotos
int photoNumber = 0; // Contador para las fotos
const char* websocket_server_host = "192.168.1.104";
const uint16_t websocket_server_port = 8888;

using namespace websockets;
WebsocketsClient client;

// PIR sensor pin
const int pirSensor = 13; // GPIO 13 (IO13)
unsigned long lastPrintTime = 0;  // Variable para almacenar el tiempo de la última impresión
const long printInterval = 600000;  // Intervalo para imprimir la MAC y IP
bool motionDetected = false; // Indicador para detección de movimiento
bool sdInitialized = false; // Indicador para la inicialización de la tarjeta SD

// Variables para notificación de WhatsApp
String token = "Bearer EAAO41nil3r4BO64FuVBT6p4ZAVPp6LPpNGi6g7ASWGmG2sCQL7p3BesHZB5VmPiv5ZAPDA825LboIakyesF8wWD2kR2JGRBd8MumUcQ0KLuGzaaSW4MZAZB9NZBWVM5JSBeLUXdLxccGM4iYO0JumpUnLk5jCDbuU4fm6p33V76ZC62UJkmuEg3c0MtMUSkYVMGYIZCeeLOD5FMIZAOqua3haQ1S28V4rISrJ0ccZD";
String servidor = "https://graph.facebook.com/v19.0/391334190720713/messages";
String payload = "{\"messaging_product\":\"whatsapp\",\"to\":\"573118666273\",\"type\":\"text\",\"text\": {\"body\": \"Alerta el esp32 con ip 5846978d3a08  ha detectado movimiento constante, por favor dirigirse a la aplicación RedSentinel para ver qué ocurre.\"}}";

// Estado del sensor PIR y contador de movimientos para WhatsApp
int contadorMovimientos = 0;// Contador de movimientos


// Declaraciones de funciones
void sendWhatsAppNotification();
void sendPhotoToServer(uint8_t *data, size_t length, String photoFileName);
String base64_encode(uint8_t *data, size_t length);
void checkPIRSensor();
void startWebSocketStream();

void setup() {


   WiFi.mode(WIFI_STA); // Configura el modo WiFi en STA (station)

  // Inicialización de Serial
    Serial.begin(115200);

    WiFiManager wm; // Inicialización del WiFiManager 

 
    
     //wm.resetSettings();// Reinicia los ajustes, elimina las credenciales guardadas

    //Automatically connect using saved credentials,
    // if connection fails, it starts an access point with the specified name ( "AutoConnectAP"),
    // if empty will auto generate SSID, if password is blank it wil be anonymous AP (wm.autoConnect())
    // then goes into a blocking loop awaiting configuration and will return success result

    bool res;
    //res = wm.autoConnect(); // nombre de AP generado automáticamente desde chipid
    // res = wm.autoConnect("AutoConnectAP"); // anonymous ap
    res = wm.autoConnect("redsentinel", "123456789"); // Nombre y contraseña del punto de acceso


    if (!res) {
        Serial.println("No se pudo conectar"); // Mensaje de fallo de conexión
        
    } 
    else {
          
        Serial.println("conectado...sí :)");// Mensaje de conexión exitosa
    }

    pinMode(2, OUTPUT); // Configura el pin 2 como salida
    delay(1000);

  Serial.begin(115200);// Inicialización de Serial
  Serial.setDebugOutput(true);// Activa la salida de depuración
  Serial.println();

 

  pinMode(pirSensor, INPUT);// Configura el pin del sensor PIR como entrada

  camera_config_t config; // Configuración de la cámara
  config.ledc_channel = LEDC_CHANNEL_0;
  config.ledc_timer = LEDC_TIMER_0;
  config.pin_d0 = Y2_GPIO_NUM;
  config.pin_d1 = Y3_GPIO_NUM;
  config.pin_d2 = Y4_GPIO_NUM;
  config.pin_d3 = Y5_GPIO_NUM;
  config.pin_d4 = Y6_GPIO_NUM;
  config.pin_d5 = Y7_GPIO_NUM;
  config.pin_d6 = Y8_GPIO_NUM;
  config.pin_d7 = Y9_GPIO_NUM;
  config.pin_xclk = XCLK_GPIO_NUM;
  config.pin_pclk = PCLK_GPIO_NUM;
  config.pin_vsync = VSYNC_GPIO_NUM;
  config.pin_href = HREF_GPIO_NUM;
  config.pin_sscb_sda = SIOD_GPIO_NUM;
  config.pin_sscb_scl = SIOC_GPIO_NUM;
  config.pin_pwdn = PWDN_GPIO_NUM;
  config.pin_reset = RESET_GPIO_NUM;
  config.xclk_freq_hz = 20000000;
  config.pixel_format = PIXFORMAT_JPEG;


// Configura el tamaño del frame y la calidad de la imagen según si se encuentra PSRAM
if (psramFound()) {
    config.frame_size = FRAMESIZE_UXGA; // Resolución alta (1600x1200)
    config.jpeg_quality = 10;           // Mejor calidad de JPEG
    config.fb_count = 2;                // Doble buffer para rendimiento
} else {
    config.frame_size = FRAMESIZE_SVGA; // Resolución moderada (800x600)
    config.jpeg_quality = 12;           // Calidad estándar
    config.fb_count = 1;                // Un buffer para dispositivos sin PSRAM
}

  esp_err_t err = esp_camera_init(&config); // Inicializa la cámara
  if (err != ESP_OK) {
    Serial.printf("El inicio de la cámara falló con error 0x%x", err);// Imprime el error de inicialización
    return;
  }

  sensor_t * s = esp_camera_sensor_get();// Obtiene el sensor de la cámara
  if (s->id.PID == OV3660_PID) {
    s->set_vflip(s, 1); // Voltea la imagen verticalmente
    s->set_brightness(s, 1); // Ajusta el brillo
    s->set_saturation(s, -2);// Ajusta la saturación
  }
  s->set_contrast(s, 1);      // Aumentar el contraste
s->set_sharpness(s, 2);     // Ajustar la nitidez
s->set_whitebal(s, 1);      // Balance de blancos automático
s->set_awb_gain(s, 1);      // Ganancia de AWB
s->set_exposure_ctrl(s, 1); // Control de exposición automático
s->set_gain_ctrl(s, 1);     // Control de ganancia automático
s->set_hmirror(s, 1); 
  s->set_framesize(s, FRAMESIZE_QVGA);// Ajusta el tamaño del frame

  #if defined(CAMERA_MODEL_M5STACK_WIDE) || defined(CAMERA_MODEL_M5STACK_ESP32CAM)
  s->set_vflip(s, 1);// Voltea la imagen verticalmente
  s->set_hmirror(s, 1);// Voltea la imagen horizontalmente
  #endif

 // Serial.println("Inicializando la tarjeta SD");// Imprime la inicialización de la tarjeta SD
  //sdInitialized = SD_MMC.begin("/sdcard", true);// Inicializa la tarjeta SD
  //if (!sdInitialized) {
    //Serial.println("No se pudo inicializar la tarjeta SD!");// Imprime el fallo de inicialización
  //} else {
    //uint8_t cardType = SD_MMC.cardType();// Obtiene el tipo de tarjeta SD
    //if (cardType == CARD_NONE) {
      //Serial.println("La ranura para tarjeta SD parece estar vacía!");// Imprime si no hay tarjeta SD
     // sdInitialized = false;
       //delay(10);
    //}
  //}

  pinMode(4, OUTPUT);// Configura el pin 4 como salida
  digitalWrite(4, LOW);// Apaga el pin 4
     delay(10);
        Serial.print(".");
    
   while (!client.connect(websocket_server_host, websocket_server_port, "/")) {
        delay(10);
        Serial.print(".");
    }
    Serial.println("Websocket Connected!");

    startWebSocketStream();  // Start the continuous streaming
}
void loop() {

   digitalWrite(2, LOW);// Apaga el pin 2
    delay(1000);// Espera 1 segundo
    digitalWrite(2, HIGH);// Enciende el pin 2
    delay(1000);// Espera 1 segundo
       // Aquí puedes agregar código para verificar el estado del WiFi y reiniciar si es necesario
   // if (WiFi.status() != WL_CONNECTED) {
        //Serial.println("WiFi disconnected, trying to reconnect...");
       // WiFiManager wm;
     //   wm.autoConnect("AutoConnectAP_duque:", "123456789");
   // }
   
  checkPIRSensor(); // Verifica el sensor PIR
 
  if (motionDetected) {
    motionDetected = false;

    for (int i = 0; i < 5; i++) {
      Serial.printf("Tomando foto %d/5...\n", i + 1);// Imprime el número de la foto

      digitalWrite(4, HIGH);// Enciende el pin 4
  
      camera_fb_t * fb = NULL;
      fb = esp_camera_fb_get();// Captura la foto
      if (!fb) {
        Serial.println("Falló la captura de la cámara");// Imprime si la captura falla
        digitalWrite(4, LOW);// Apaga el pin 4
        continue;
         delay(10);
      }

      String photoFileName = photoPrefix + String(photoNumber) + "_" + String(i + 1) + ".jpg";// Crea el nombre del archivo de la foto
      if (sdInitialized) {
        fs::FS &fs = SD_MMC;// Obtiene el sistema de archivos
        Serial.printf("Nombre del archivo de imagen: %s\n", photoFileName.c_str());// Imprime el nombre del archivo

        File file = fs.open(photoFileName.c_str(), FILE_WRITE);// Abre el archivo en modo escritura
        if (!file) {
          Serial.println("No se pudo abrir el archivo en modo de escritura");// Imprime si falla la apertura del archivo
        } else {
          file.write(fb->buf, fb->len);// Imprime si falla la apertura del archivo
          Serial.printf("Archivo guardado en la ruta: %s\n", photoFileName.c_str());// Imprime la ruta del archivo
          file.close();
          
        }
      }

      sendPhotoToServer(fb->buf, fb->len, photoFileName);// Envía la foto al servidor
      esp_camera_fb_return(fb);// Devuelve el framebuffer

      digitalWrite(4, LOW);// Apaga el pin 4
    
    }
    photoNumber++;// Incrementa el número de fotos
  }

  printMacAndIP();
}
void sendPhotoToServer(uint8_t *data, size_t length, String photoFileName) {
  if (WiFi.status() == WL_CONNECTED) {
    HTTPClient http;
    String url = "https://techinnovadigitals.com/miguel/uploads/esp32_foto_clase.php";
    String boundary = "----ESP32Boundary";

    http.begin(url);
    http.addHeader("Content-Type", "multipart/form-data; boundary=" + boundary);

    String macAddress = getMACAddress();

    String bodyStart = "--" + boundary + "\r\n" +
                       "Content-Disposition: form-data; name=\"mac\"\r\n\r\n" + macAddress + "\r\n" +
                       "--" + boundary + "\r\n" +
                       "Content-Disposition: form-data; name=\"tipo\"\r\n\r\nimagen\r\n" +
                       "--" + boundary + "\r\n" +
                       "Content-Disposition: form-data; name=\"nombre_archivo\"\r\n\r\n" + photoFileName + "\r\n" +
                       "--" + boundary + "\r\n" +
                       "Content-Disposition: form-data; name=\"archivo\"; filename=\"" + photoFileName + "\"\r\n" +
                       "Content-Type: image/jpeg\r\n\r\n";

    String bodyEnd = "\r\n--" + boundary + "--\r\n";

    WiFiClient* stream = http.getStreamPtr();
    stream->print(bodyStart);       // Enviar encabezado
    stream->write(data, length);    // Enviar bytes reales de la foto
    stream->print(bodyEnd);         // Enviar final del multipart

    int httpResponseCode = http.POST(""); // POST vacío, ya escribimos el cuerpo
    if (httpResponseCode > 0) {
      String response = http.getString();
      Serial.println("HTTP Response:");
      Serial.println(response);
    } else {
      Serial.print("Error in sending POST: ");
      Serial.println(httpResponseCode);
    }
    http.end();
  } else {
    Serial.println("WiFi disconnected");
  }
}
 
// Función para obtener la dirección MAC en el formato específico
String getMACAddress() {
  uint64_t chipId = ESP.getEfuseMac(); // Obtener el chip ID del ESP32
  String macAddress = String((uint32_t)(chipId >> 32), HEX) + String((uint32_t)chipId, HEX);
  macAddress.toUpperCase(); // Convertir a mayúsculas
  return macAddress;
}
void startWebSocketStream() {
    xTaskCreatePinnedToCore(
        [](void *param) {
            while (true) {
                camera_fb_t *fb = esp_camera_fb_get();
                if (!fb) {
                    Serial.println("Falló la captura de la cámara para streaming");
                    continue;
                }

                if (fb->format == PIXFORMAT_JPEG) {
                    client.sendBinary((const char*) fb->buf, fb->len);
                }

                esp_camera_fb_return(fb);
                delay(10);  //Ajuste el retraso para controlar la velocidad de transmisión
            }
        },
        "WebSocketStream",
        8192,
        NULL,
        1,
        NULL,
        0
    );
}

void checkPIRSensor() {
   // Función para verificar el estado del sensor PIR                                                                                     
  int valpir = digitalRead(pirSensor); // Lee el estado del sensor PIR
  static unsigned long lastMotionTime = 0;// Variable estática para almacenar el último tiempo de detección de movimiento


  if (valpir == HIGH && millis()) { // Si se detecta movimiento y ha pasado el tiempo de debounce (1000 milisegundos)
    lastMotionTime = millis();// Actualiza el tiempo de la última detección de movimiento
    motionDetected = true;// Establece la bandera de detección de movimiento a verdadero
    contadorMovimientos++;// Incrementa el contador de movimientos detectados
  // Retardo de 1000 milisegundos después de detectar movimiento
    if (contadorMovimientos >= 3) {// Si se han detectado 3 o más movimientos
      sendWhatsAppNotification();// Llama a la función para enviar una notificación por WhatsApp
      contadorMovimientos = 0;// Reinicia el contador de movimientos
    }
  } else if (valpir == LOW) {
    contadorMovimientos = 0;// Reinicia el contador de movimientos si no hay detección de movimiento
  }
  insertMovimiento(valpir); // Inserta el estado del sensor PIR en la base de datos
}

void sendWhatsAppNotification() {
  // Función para enviar una notificación por WhatsApp
  if (WiFi.status() == WL_CONNECTED) {// Verifica si el dispositivo está conectado a WiFi
    HTTPClient http;
    http.begin(servidor.c_str());// Inicia la comunicación con el servidor especificado
    http.addHeader("Content-Type", "application/json");// Agrega encabezados HTTP necesarios
    http.addHeader("Authorization", token);// Agrega el token de autorización
    int httpPostCode = http.POST(payload);// Realiza una solicitud POST al servidor

    if (httpPostCode > 0) {// Si la solicitud POST fue exitosa
      Serial.print("Código de respuesta HTTP POST: "); // Imprime el código de respuesta HTTP
      Serial.println(httpPostCode);
      String response = http.getString();// Obtiene la respuesta del servidor
      Serial.println("Respuesta del servidor: ");// Imprime la respuesta del servidor
      Serial.println(response);
    } else {// Si hubo un error en la solicitud POST
      Serial.print("Error al enviar el POST, código: ");// Imprime el código de error HTTP
      Serial.println(httpPostCode);
    }
    http.end();// Finaliza la comunicación HTTP
  } else {
    Serial.println("WiFi Desconectado");// Imprime un mensaje si el WiFi está desconectado
  }
}



void insertMovimiento(int valorMovimiento) {
  // Función para insertar datos de movimiento en la base de datos
  if (WiFi.status() == WL_CONNECTED) {// Verifica si el dispositivo está conectado a WiFi
    HTTPClient http;
    http.begin("https://techinnovadigitals.com/miguel/uploads/esp32_movimiento_clase.php");// Inicia la comunicación con el servidor para insertar datos de movimiento
    http.addHeader("Content-Type", "application/x-www-form-urlencoded");// Agrega encabezados HTTP necesarios


    uint64_t chipId = ESP.getEfuseMac(); // Obtiene la dirección MAC del dispositivo
    String macAddress = String((uint32_t)(chipId >> 32), HEX) + String((uint32_t)chipId, HEX); // Convierte la dirección MAC en formato hexadecimal
 // Convierte la dirección MAC en formato hexadecimal
    String postData = "mac=" + macAddress + "&val_movimiento=" + String(valorMovimiento);
    int httpResponseCode = http.POST(postData);// Realiza una solicitud POST al servidor con los datos construidos

 delay(10);
    if (httpResponseCode > 0) {// Si la solicitud POST fue exitosa
      String response = http.getString();// Obtiene la respuesta del servidor
      Serial.println("HTTP Response: ");// Imprime la respuesta del servidor
      Serial.println(response);
    } else {
      Serial.print("Error in sending POST: ");// Imprime el código de error HTTP
      Serial.println(httpResponseCode);
    }
    http.end();// Finaliza la comunicación HTTP
  } else {
    Serial.println("WiFi disconnected");// Imprime un mensaje si el WiFi está desconectado
  }
}

void printMacAndIP() {
  // Función para imprimir la dirección MAC y la dirección IP del dispositivo
  unsigned long currentTime = millis();// Obtiene el tiempo actual en milisegundos
  if (currentTime - lastPrintTime >= printInterval) {// Verifica si ha pasado el intervalo de impresión
    Serial.print("MAC: ");
    Serial.println(WiFi.macAddress());// Imprime la dirección MAC del dispositivo
    Serial.print("IP: ");
    Serial.println(WiFi.localIP());// Imprime la dirección IP local del dispositivo
    lastPrintTime = currentTime;// Actualiza el último tiempo de impresión
  }
}