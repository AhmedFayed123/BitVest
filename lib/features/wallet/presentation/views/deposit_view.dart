import 'package:bitvest/core/components/widgets/circle_loading.dart';
import 'package:material_ui/material_ui.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:get/get.dart';

import '../../../../core/components/widgets/custom_button.dart';
import '../../../../core/components/widgets/custom_text_form_field.dart';
import '../../../../core/constant/colors.dart';
import '../../../../core/constant/icons.dart';
import '../../../../core/constant/strings.dart';
import '../controllers/deposit_controller.dart';

class DepositView extends StatefulWidget {
  const DepositView({super.key});

  @override
  State<DepositView> createState() => _DepositViewState();
}

class _DepositViewState extends State<DepositView> {
  final DepositController controller = Get.put(DepositController());
  final TextEditingController amountController = TextEditingController();

  @override
  void dispose() {
    amountController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Deposit'),
        centerTitle: true,
        leading: IconButton(
          icon: const Icon(AppIcons.back_arrow, color: kPrimaryTextColor),
          onPressed: () {
            Get.back();
          },
        ),
      ),
      body: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          children: [
            CustomTextFormField(
              hintText: Strings.amount,
              controller: amountController,
              keyboardType: TextInputType.number,
            ),
            SizedBox(height: 20.h),
            Obx(() {
              return controller.isLoading.value
                  ? const CircleLoading()
                  : CustomButton(
                      text: "Start Deposit",
                      onPressed: () {
                        final amount = double.tryParse(amountController.text);
                        if (amount != null) {
                          controller.startDeposit(amount);
                        } else {
                          Get.snackbar('Alert', 'Please enter a valid amount');
                        }
                      },
                      isLoading: controller.isLoading.value,
                    );
            }),
            const SizedBox(height: 20),
            Obx(() {
              if (controller.paymentResult.value.isNotEmpty) {
                return Text(
                  'Payment Result:\n${controller.paymentResult.value}',
                  style: const TextStyle(color: Colors.green),
                );
              }
              return Container();
            }),
          ],
        ),
      ),
    );
  }
}
