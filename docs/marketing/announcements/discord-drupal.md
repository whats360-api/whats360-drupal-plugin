# Discord — سيرفرات دروبال — نص جاهز

**الحالة:** التسجيل واقف على hCaptcha. النص جاهز لأول رسالة في قناة `#contributed-modules` أو `#commerce`.

## رسالة قصيرة (قناة المساعدة)

مساء الخير — بنيت موديول Drupal Commerce بيبعت رسالة واتساب للعميل لما الطلب يتغير حالته. اللي ممكن يفيد أي حد هنا مش الواتساب نفسه، بل التصميم:

- الإرسال خارج حفظ الطلب: الطابور والـQueueWorker.
- claim ذري قبل الإرسال + بصمة تمنع الرسالة المكررة.
- سلّم إعادة محاولة بيفرّق بين 429/5xx (تتكرر) و4xx (لأ) وtimeout (unknown، مش إعادة إرسال).
- Sandbox بيمنع أي طلب خارجي على نسخة الستيدج.

الكود: https://github.com/whats360-api/whats360-drupal-plugin
Packagist: https://packagist.org/packages/whats360/whats360-order-alerts
صفحة المشروع على دروبال: https://www.drupal.org/project/whats360_order_alerts

لو حد بيشتغل على Commerce وعايز يراجع تصميم الطابور، أنا حابب أسمع رأيه.
