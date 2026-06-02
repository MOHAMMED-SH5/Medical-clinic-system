<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/smart-clicnk/config/session.php';
header('Content-Type: application/json');

$message = trim($_POST['message'] ?? '');
$lang    = in_array($_POST['lang'] ?? 'en', ['en','ar']) ? ($_POST['lang'] ?? 'en') : 'en';

if (!$message) {
    echo json_encode(['reply' => $lang === 'ar' ? 'اكتب رسالتك.' : 'Please type a message.']);
    exit;
}

$msg = mb_strtolower($message);

$intents = [
    [
        'patterns' => ['hello','hi','hey','good morning','good afternoon','مرحبا','مرحبً','السلام','اهلا','هلا','صباح','مساء'],
        'en' => 'Hello! 👋 I\'m your Smart Clinic assistant. I can help you with appointments, prescriptions, doctors, and clinic info. What do you need?',
        'ar' => 'مرحباً! 👋 أنا مساعدك في العيادة الذكية. يمكنني مساعدتك في المواعيد والوصفات والأطباء ومعلومات العيادة. كيف يمكنني مساعدتك؟'
    ],
    [
        'patterns' => ['book','appointment','schedule','reserve','حجز','موعد','احجز'],
        'en' => 'To book an appointment 📅:<br>1. Go to <a href="/smart-clicnk/modules/patient/book_appointment.php" style="color:#0ea5e9;">Book Appointment</a><br>2. Choose your doctor<br>3. Select date and available time slot<br>4. Confirm your booking',
        'ar' => 'لحجز موعد 📅:<br>1. اذهب إلى <a href="/smart-clicnk/modules/patient/book_appointment.php" style="color:#0ea5e9;">حجز موعد</a><br>2. اختر طبيبك<br>3. حدد التاريخ والوقت المتاح<br>4. أكّد حجزك'
    ],
    [
        'patterns' => ['cancel','cancellation','الغاء','إلغاء','الغ'],
        'en' => 'To cancel an appointment ❌:<br>Go to <a href="/smart-clicnk/modules/patient/appointments.php" style="color:#0ea5e9;">My Appointments</a> and click Cancel next to the appointment you want to remove.',
        'ar' => 'لإلغاء موعد ❌:<br>اذهب إلى <a href="/smart-clicnk/modules/patient/appointments.php" style="color:#0ea5e9;">مواعيدي</a> واضغط إلغاء بجانب الموعد المطلوب.'
    ],
    [
        'patterns' => ['hour','open','working','timing','when','clinic','ساعات','دوام','اوقات','وقت العمل','متى تفتح'],
        'en' => '🕐 Clinic Hours:<br><strong>Sat–Thu:</strong> 8:00 AM – 8:00 PM<br><strong>Friday:</strong> Closed<br>Emergency line available 24/7.',
        'ar' => '🕐 أوقات العيادة:<br><strong>السبت–الخميس:</strong> 8:00 صباحاً – 8:00 مساءً<br><strong>الجمعة:</strong> مغلق<br>خط الطوارئ متاح 24/7.'
    ],
    [
        'patterns' => ['doctor','specialist','physician','find','طبيب','دكتور','اطباء','اختصاصي','ابحث عن'],
        'en' => 'You can browse all available doctors and their specializations here: <a href="/smart-clicnk/modules/patient/doctors.php" style="color:#0ea5e9;">Find Doctors 👨‍⚕️</a>',
        'ar' => 'يمكنك استعراض جميع الأطباء وتخصصاتهم هنا: <a href="/smart-clicnk/modules/patient/doctors.php" style="color:#0ea5e9;">البحث عن أطباء 👨‍⚕️</a>'
    ],
    [
        'patterns' => ['prescription','medicine','medication','drug','دواء','وصفة','علاج','ادوية'],
        'en' => 'Your prescriptions are available here: <a href="/smart-clicnk/modules/patient/prescriptions.php" style="color:#0ea5e9;">My Prescriptions 💊</a><br>If you need a new prescription, please book an appointment with your doctor.',
        'ar' => 'وصفاتك الطبية متاحة هنا: <a href="/smart-clicnk/modules/patient/prescriptions.php" style="color:#0ea5e9;">وصفاتي الطبية 💊</a><br>إذا احتجت وصفة جديدة، احجز موعداً مع طبيبك.'
    ],
    [
        'patterns' => ['result','report','test','lab','نتيجة','تقرير','تحليل','مختبر'],
        'en' => '📋 Lab results and reports are shared by your doctor during appointments. Check your <a href="/smart-clicnk/modules/patient/appointments.php" style="color:#0ea5e9;">appointment details</a> for any notes.',
        'ar' => '📋 نتائج التحاليل والتقارير يشاركها طبيبك خلال المواعيد. تحقق من <a href="/smart-clicnk/modules/patient/appointments.php" style="color:#0ea5e9;">تفاصيل موعدك</a> للاطلاع على الملاحظات.'
    ],
    [
        'patterns' => ['pain','hurt','ache','fever','sick','emergency','الم','وجع','حمى','مريض','طارئ','طوارئ'],
        'en' => '⚠️ <strong>Important:</strong> I\'m not a diagnostic tool. For urgent or severe symptoms, please call emergency services or visit the clinic immediately.<br><br>For non-urgent issues, I can help you <a href="/smart-clicnk/modules/patient/book_appointment.php" style="color:#0ea5e9;">book an appointment</a>.',
        'ar' => '⚠️ <strong>تنبيه:</strong> أنا لست أداة تشخيص طبي. للأعراض العاجلة أو الشديدة، يرجى الاتصال بالطوارئ أو التوجه للعيادة فوراً.<br><br>للحالات غير العاجلة، يمكنني مساعدتك في <a href="/smart-clicnk/modules/patient/book_appointment.php" style="color:#0ea5e9;">حجز موعد</a>.'
    ],
    [
        'patterns' => ['profile','account','information','info','الملف','حساب','معلوماتي','بياناتي'],
        'en' => 'You can view and edit your profile here: <a href="/smart-clicnk/modules/patient/profile.php" style="color:#0ea5e9;">My Profile 👤</a>',
        'ar' => 'يمكنك عرض وتعديل ملفك الشخصي هنا: <a href="/smart-clicnk/modules/patient/profile.php" style="color:#0ea5e9;">ملفي الشخصي 👤</a>'
    ],
    [
        'patterns' => ['cost','price','fee','insurance','تكلفة','سعر','رسوم','تأمين','كم سعر'],
        'en' => '💰 Consultation fees vary by doctor and specialization. You can view doctor fees on the <a href="/smart-clicnk/modules/patient/doctors.php" style="color:#0ea5e9;">Doctors page</a>. We also accept most insurance providers.',
        'ar' => '💰 رسوم الاستشارة تختلف حسب الطبيب والتخصص. يمكنك الاطلاع على رسوم الأطباء في <a href="/smart-clicnk/modules/patient/doctors.php" style="color:#0ea5e9;">صفحة الأطباء</a>. نقبل معظم شركات التأمين.'
    ],
    [
        'patterns' => ['help','option','what can','كيف','مساعدة','ماذا تعرف','خيارات'],
        'en' => '🤖 I can help you with:<br>• 📅 Book / cancel appointments<br>• 👨‍⚕️ Find doctors<br>• 💊 View prescriptions<br>• 🕐 Clinic hours<br>• 💰 Fees & insurance<br>• 📋 Lab results info<br><br>Just type your question!',
        'ar' => '🤖 يمكنني مساعدتك في:<br>• 📅 حجز / إلغاء المواعيد<br>• 👨‍⚕️ إيجاد الأطباء<br>• 💊 عرض الوصفات الطبية<br>• 🕐 أوقات العيادة<br>• 💰 الرسوم والتأمين<br>• 📋 معلومات نتائج التحاليل<br><br>فقط اكتب سؤالك!'
    ],
    [
        'patterns' => ['thank','شكرا','شكراً','ممتاز','رائع','thanks'],
        'en' => 'You\'re welcome! 😊 Is there anything else I can help you with?',
        'ar' => 'على الرحب والسعة! 😊 هل هناك أي شيء آخر يمكنني مساعدتك به؟'
    ],
];

// Match intent
$reply = null;
foreach ($intents as $intent) {
    foreach ($intent['patterns'] as $pattern) {
        if (mb_strpos($msg, $pattern) !== false) {
            $reply = $intent[$lang];
            break 2;
        }
    }
}

if (!$reply) {
    $reply = $lang === 'ar'
        ? 'لم أفهم سؤالك تماماً. 🤔 يمكنك سؤالي عن المواعيد، الأطباء، الأدوية، أوقات العمل، أو اكتب "<strong>مساعدة</strong>" لرؤية خياراتي.'
        : 'I\'m not sure I understood that. 🤔 You can ask me about appointments, doctors, prescriptions, clinic hours, or type "<strong>help</strong>" to see all options.';
}

echo json_encode(['reply' => $reply]);
