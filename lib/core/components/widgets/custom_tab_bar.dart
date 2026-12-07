import 'package:bitvest/core/constant/colors.dart';
import 'package:bitvest/core/settings/theme.dart';
import 'package:material_ui/material_ui.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

class CustomTabBar extends StatelessWidget {
  const CustomTabBar({
    super.key,
    required this.tabs,
    required this.tabBarViewChildren,
    this.tabBarViewHeight = 295.0,
  });

  final List<Tab> tabs;
  final List<Widget> tabBarViewChildren;
  final double tabBarViewHeight;

  @override
  Widget build(BuildContext context) {
    return DefaultTabController(
      length: tabs.length,
      child: Column(
        children: [
          TabBar(

            labelColor: kWhiteColor,
            unselectedLabelColor: kGreyColor,
            indicatorColor: kAmberColor,
            tabs: tabs,
          ),
          SizedBox(height: 10.h),
          SizedBox(
            height: tabBarViewHeight.h,
            child: TabBarView(
              children: tabBarViewChildren,
            ),
          ),
        ],
      ),
    );
  }
}
