# Manual de Instalación y Configuración

Este documento detalla los requisitos del sistema, los pasos para la puesta en marcha y los usuarios de prueba disponibles.

---

## Requisitos del Servidor

Para ejecutar la aplicación correctamente, el entorno debe cumplir con los siguientes requisitos:

- **PHP**: Versión 8.0 o superior.
- **Base de Datos**: MySQL 5.7+ o MariaDB 10.3+.
- **Extensiones de PHP**:
  - `pdo_mysql` (para la comunicación con la base de datos).
  - `session` (para la gestión de sesiones de usuario).
  - `json` (para los endpoints de la API REST).
- **Servidor Web**: Apache (con módulo `mod_rewrite` habilitado para soporte del archivo `.htaccess`) o Nginx configurado adecuadamente. También se puede utilizar el servidor de desarrollo integrado de PHP.

---

## Pasos de Configuración

### 1. Preparar la Base de Datos
1. Inicie su servidor de base de datos MySQL/MariaDB.
2. Importe el archivo `database.sql` incluido en la raíz del proyecto para crear la base de datos `origami_gestion`, sus tablas y cargar los datos iniciales de prueba:
   ```bash
   mysql -u root -p < database.sql
   ```

### 2. Configurar la Conexión
1. Abra el archivo de configuración en [config/db.php](file:///Users/certideal/Projetos/prueba-origami/config/db.php).
2. Modifique las variables de conexión según su entorno local:
   ```php
   $host = '127.0.0.1';
   $db   = 'origami_gestion';
   $user = 'su_usuario';
   $pass = 'su_contraseña';
   ```

### 3. Iniciar el Servidor de Desarrollo
Si utiliza el servidor integrado de PHP, ejecute el siguiente comando en el directorio raíz del proyecto (donde se encuentra `router.php`):
```bash
php -S localhost:8000 router.php
```
Luego, abra su navegador e ingrese a `http://localhost:8000`.

---

## Usuarios de Prueba y Credenciales

El script SQL pre-carga 5 usuarios con diferentes roles para probar el sistema:

| Nombre | Rol | Correo Electrónico (Login) | Contraseña |
| :--- | :--- | :--- | :--- |
| **Admin Sistema** | Administrador | `admin@empresa.com` | `Admin1234` |
| **Jefe Proyecto 1** | Jefe de Proyecto | `jefe1@empresa.com` | `Jefe1234` |
| **Jefe Proyecto 2** | Jefe de Proyecto | `jefe2@empresa.com` | `Jefe5678` |
| **Colaborador 1** | Colaborador | `colab1@empresa.com` | `Colab1234` |
| **Colaborador 2** | Colaborador | `colab2@empresa.com` | `Colab5678` |
