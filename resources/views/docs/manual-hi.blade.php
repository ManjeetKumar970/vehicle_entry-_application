<x-app-layout title="Staff Manual (स्टाफ गाइड)" headerTitle="P.K. CONSTRUCTION — स्टाफ उपयोग गाइड (हिन्दी)">
    <div class="max-w-4xl mx-auto bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm space-y-6 text-sm leading-relaxed text-slate-800">
        <div>
            <h2 class="text-xl font-extrabold text-navy-800">1. नया DO (Delivery Order) कैसे बनाएं?</h2>
            <ol class="list-decimal ms-5 mt-2 space-y-1">
                <li>साइडबार में <strong>➕ नया DO</strong> पर क्लिक करें।</li>
                <li>गाड़ी कोड (जैसे <code>PK0001</code>) या गाड़ी नंबर लिखकर गाड़ी चुनें — गाड़ी के टायर, मालिक व ड्राइवर अपने आप भर जाएंगे।</li>
                <li>सॉफ्टवेयर अपने आप जांच लेगा कि उस तारीख़ में इस गाड़ी का यह <strong>1st Load</strong> है या <strong>2nd+ Load</strong>, और सही रेट भर देगा।</li>
                <li><strong>Cash (नकद)</strong> या <strong>Credit (उधार)</strong> चुनें। Cash में आंशिक राशि भी लिखी जा सकती है (बाकी बकाया खाते में जुड़ेगा)।</li>
                <li><strong>Save &amp; Print Receipt</strong> दबाएं — A4 या 80mm थर्मल प्रिंटर से रसीद प्रिंट या WhatsApp करें।</li>
            </ol>
        </div>

        <div>
            <h2 class="text-xl font-extrabold text-navy-800">2. उधार पेमेंट (Credit Payment) कैसे जमा करें?</h2>
            <ol class="list-decimal ms-5 mt-2 space-y-1">
                <li><strong>Credit Payments → + Record Payment</strong> पर जाएं।</li>
                <li>गाड़ी चुनें और प्राप्त राशि दर्ज करें (Cash / UPI / Bank)।</li>
                <li>नीचे स्क्रीन पर अपने आप दिख जाएगा कि पैसा सबसे पुराने बकाया DO में किस क्रम से (FIFO) समायोजित हो रहा है।</li>
                <li>यदि राशि बकाया से अधिक है, तो अतिरिक्त राशि <strong>Advance</strong> के रूप में सुरक्षित रहेगी और अगले उधार DO में अपने आप कट जाएगी।</li>
            </ol>
        </div>

        <div>
            <h2 class="text-xl font-extrabold text-navy-800">3. दैनिक खर्च और रोकड़ बही (Expense &amp; Cash Book)</h2>
            <ol class="list-decimal ms-5 mt-2 space-y-1">
                <li><strong>Daily Expenses</strong> में तारीख़, श्रेणी (मजदूरी, डीजल आदि), राशि, और बिल की फोटो जोड़ें। पुराने रजिस्टर की प्रविष्टियाँ भी पुरानी तारीख़ चुनकर दर्ज की जा सकती हैं।</li>
                <li><strong>Cash Book / Day Lock</strong> में दिन की शुरुआत का कैश + नकद DO + नकद पेमेंट − नकद खर्च = शाम का क्लोज़िंग कैश देखें।</li>
                <li>एडमिन <strong>Lock This Date</strong> दबाकर दिन लॉक कर सकते हैं ताकि कोई पिछली तारीख़ में बदलाव न कर सके।</li>
            </ol>
        </div>

        <div>
            <h2 class="text-xl font-extrabold text-navy-800">4. रिपोर्ट्स एवं खाता स्टेटमेंट</h2>
            <p class="mt-2"><strong>Khata / Ledger</strong> से किसी भी गाड़ी का पूरा हिसाब PDF/Print निकालें और WhatsApp रिमाइंडर भेजें। <strong>Reports</strong> मेनू से सभी 20 रिपोर्ट्स Excel, CSV और PDF में डाउनलोड की जा सकती हैं।</p>
        </div>
    </div>
</x-app-layout>
