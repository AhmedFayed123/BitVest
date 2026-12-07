import 'package:bitvest/features/market/presentation/views/widgets/all_list.dart';
import 'package:bitvest/features/market/presentation/views/widgets/favourites_list.dart';
import 'package:bitvest/features/market/presentation/views/widgets/hot_list.dart';
import 'package:bitvest/features/market/presentation/views/widgets/new_list.dart';
import 'package:material_ui/material_ui.dart';
import '../../../../core/components/widgets/custom_tab_bar.dart';


class MarketView extends StatelessWidget {
  const MarketView({super.key});

  @override
  Widget build(BuildContext context) {

    return Scaffold(
      appBar: AppBar(
        title: const Text(
          'Market',
        ),
      ),
      body: const CustomTabBar(
        tabBarViewHeight: 580,
        tabs: [
          Tab(text: "All"),
          Tab(text: "Hot"),
          Tab(text: "New"),
          Tab(text: "Favorites"),
        ],
        tabBarViewChildren: [
          AllList(),
          HotList(),
          NewList(),
          FavouritesList(),
        ],
      ),
    );
  }
}
