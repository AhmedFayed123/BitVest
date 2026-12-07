import 'package:material_ui/material_ui.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:get/get.dart';
import 'package:skeletonizer/skeletonizer.dart';
import '../../../../../core/components/widgets/custom_crypto_list_item.dart';
import '../../../../../core/constant/clases.dart';
import '../../../../../core/constant/colors.dart';
import '../../../../home/presentation/controllers/home_controller/home_controller.dart';
import '../../../../trade/presentation/views/coin_details_view.dart';

class HotList extends StatelessWidget {
  const HotList({super.key});

  @override
  Widget build(BuildContext context) {
    final HomeController homeController = Get.put(HomeController());

    return SizedBox(
      child: Obx(() {
        if (homeController.isLoading.value) {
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

        final highestVolumeCoins = homeController.highestVolume.value?.coins ?? [];

        if (highestVolumeCoins.isEmpty) {
          return RefreshIndicator(
            color: kAmberColor,
            backgroundColor: kBlackColor,
            strokeWidth: 3,
            onRefresh: homeController.refreshData,
            child: SingleChildScrollView(
              physics: const AlwaysScrollableScrollPhysics(),
              child: SizedBox(
                height: 500.h,
                child: const Center(
                  child: Text(
                    "No highest volume coins available",
                    style: TextStyle(color: Colors.white),
                  ),
                ),
              ),
            ),
          );
        }

        return RefreshIndicator(
          color: kAmberColor,
          backgroundColor: kBlackColor,
          strokeWidth: 3,
          onRefresh: homeController.refreshData,
          child: ListView.builder(
            scrollDirection: Axis.vertical,
            itemCount: highestVolumeCoins.length,
            itemBuilder: (context, index) {
              final coin = highestVolumeCoins[index];
          
              return CustomCryptoListItem(
                name: coin.name,
                symbol: coin.symbol.toUpperCase(),
                price: "\$${coin.price.toStringAsFixed(2)}",
                change: "${coin.changeRateUsdt.toStringAsFixed(2)} USDT",
                percent: "${coin.changeRatePercentage.toStringAsFixed(2)}%",
                isNegative: coin.changeRatePercentage < 0,
                chartData: generateDummyChartData(coin.changeRatePercentage),
                img: coin.icon,
                onTap: () => Get.to(() => CoinDetailsView(coinId: coin.id)), id: coin.id,
              );
            },
          ),
        );
      }),
    );
  }
}
