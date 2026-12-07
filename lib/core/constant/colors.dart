import 'package:material_ui/material_ui.dart';

/// Define the missing color
const kSuccessTextColor = Color(0xFF4CAF50);  // Green color for success
/// Primary Colors
const Color kPrimaryColor = Color(0xFF2A2A2A);
const Color kSecondaryColor = Color(0xFF4CAF50);
const Color kAccentColor = Color(0xFFFF9800);
const Color kHighlightColor = Color(0xFF2196F3);

/// Background Colors
const Color kBackgroundColor = Color(0xFF121212);
const Color kCardBackgroundColor = Color(0xFF1E1E1E);
const Color kFieldBackgroundColor = Color(0xFF2C2C2C);

/// Text Colors
const Color kPrimaryTextColor = Color(0xFFE0E0E0);
const Color kSecondaryTextColor = Color(0xFFBDBDBD);
const Color kHeadingTextColor = Color(0xFFFFFFFF);
const Color kHintTextColor = Color(0xFF757575);
const Color kErrorTextColor = Color(0xFFEF5350);

/// Status Colors
const Color kPositiveTrendColor = Color(0xFF4CAF50);
const Color kNegativeTrendColor = Color(0xFFEF5350);
const Color kNeutralTrendColor = Color(0xFF2196F3);

/// Button Colors
const Color kButtonPrimaryColor = Color(0xFFF0B323);
const Color kButtonSecondaryColor = Color(0xFFFF9800);
const Color kButtonTextColor = Colors.black54;

/// Border and Divider Colors
const Color kDividerColor = Color(0xFF444444);
const Color kBorderColor = Color(0xFF757575);

/// Icon Colors
const Color kIconColor = Color(0xFFBDBDBD);
const Color kIconActiveColor = Color(0xFF4CAF50);

/// Chart Colors
const Color kChartPositiveColor = Color(0xFF4CAF50);
const Color kChartNegativeColor = Color(0xFFEF5350);
const Color kChartNeutralColor = Color(0xFF2196F3);

/// Gradient Colors
const Gradient kPrimaryGradient = LinearGradient(
  begin: Alignment.topLeft,
  end: Alignment.bottomRight,
  colors: [Color(0xFF2196F3), Color(0xFF4CAF50)],
);

const Gradient kSecondaryGradient = LinearGradient(
  begin: Alignment.topLeft,
  end: Alignment.bottomRight,
  colors: [Color(0xFFEF5350), Color(0xFFFF9800)],
);

/// Shadows
const List<BoxShadow> kCardShadow = [
  BoxShadow(
    color: Color(0x44000000),
    offset: Offset(0.0, 4.0),
    blurRadius: 10.0,
  ),
];

const List<BoxShadow> kButtonShadow = [
  BoxShadow(
    color: Color(0x29000000),
    offset: Offset(0.0, 2.0),
    blurRadius: 4.0,
  ),
];

/// Crypto-related Colors
const Color kCryptoColorBitcoin = Color(0xFFFF9900);
const Color kCryptoColorEthereum = Color(0xFF3C3C3D);
const Color kCryptoColorRipple = Color(0xFF00A9C0);
const Color kCryptoColorLitecoin = Color(0xFFB0B0B0);
const Color kCryptoColorCardano = Color(0xFF0F5C7F);

/// Other Colors
const Color kWhiteColor = Colors.white;
const Color kBlackColor = Colors.black;
const Color kAmberColor = Colors.amber;
const Color kTransparentColor = Colors.transparent;

/// Progress Colors
const Color kProgressColor = Color(0xFF4CAF50);
const Color kProgressBackgroundColor = Color(0xFF2C2C2C);
