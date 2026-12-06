import 'package:intl/intl.dart';

class AppConstant {
  // Android emulator reaches the host machine through 10.0.2.2. Override on
  // a phone or another target with --dart-define=API_BASE_URL=http://<LAN-IP>:18080/api/.
  static const String baseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'http://10.0.2.2:18080/api/',
  );
  static const String kToken = 'token';

  static String currentLanguage =
  Intl.getCurrentLocale() == 'en_US' ? 'en' : 'ar';
}
