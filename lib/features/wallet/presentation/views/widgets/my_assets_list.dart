import 'package:bitvest/features/wallet/presentation/controllers/wallet_controller.dart';
import 'package:bitvest/features/wallet/presentation/views/widgets/wallet_asset_item.dart';
import 'package:material_ui/material_ui.dart';
import 'package:get/get.dart';
import 'package:skeletonizer/skeletonizer.dart';

import '../../../../../core/components/widgets/custom_crypto_list_item.dart';
import '../../../../../core/constant/clases.dart';
import '../../../../trade/presentation/views/coin_details_view.dart';

class MyAssetsList extends StatelessWidget {
  const MyAssetsList({super.key});

  @override
  Widget build(BuildContext context) {
    final WalletController controller = Get.find<WalletController>();

    return SizedBox(
      child: Obx(() {
        if (controller.isLoading.value) {
          return Skeletonizer(
            enabled: true,
            child: ListView.builder(
              scrollDirection: Axis.vertical,
              itemCount: 5,
              itemBuilder: (context, index) {
                return CustomCryptoListItem(
                  name: "Loading...",
                  symbol: "---",
                  price: "\$0.00",
                  change: "0.00 USDT",
                  percent: "0.00%",
                  isNegative: false,
                  chartData: generateDummyChartData(0),
                  img: '',
                  onTap: () {}, id: '',
                );
              },
            ),
          );
        }

        final walletsCoins = controller.wallets.value.data?.coinsoftheuser;

        if (walletsCoins == null || walletsCoins.isEmpty) {
          return const Center(
            child: Text(
              "No wallets coins available",
              style: TextStyle(color: Colors.white),
            ),
          );
        }

        return ListView.builder(
          scrollDirection: Axis.vertical,
          itemCount: walletsCoins.length,
          itemBuilder: (context, index) {
            final coin = walletsCoins[index];
            return WalletAssetItem(
              name: coin.name ?? "Unknown",
              symbol: coin.symbol?.toUpperCase() ?? "N/A",
              price: coin.price ?? 0.0,
              changeRateUsdt: coin.changeRateUsdt ?? 0.0,
              changeRatePercentage: coin.changeRatePercentage ?? 0.0,
              balance: coin.balance ?? "0",
              icon: coin.icon ?? '',
              isNegative: (coin.changeRatePercentage ?? 0) < 0,
              onTap: () => Get.to(() => CoinDetailsView(coinId: coin.id ?? '')),
            );
          },
        );
      }),
    );
  }
}
