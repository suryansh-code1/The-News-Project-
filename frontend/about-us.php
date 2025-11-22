<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>हमारे बारे में - The Power Politics</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    
    <style>
      /* You can include the same custom styles from navbar.php here or link to a central stylesheet */
      .top-bar { background: #00AEEF !important ; }
    </style>
</head>
<body class="bg-gray-100">

    <?php 
      // Includes the navigation bar
      include '../news-api/includes/navbar.php'; 
    ?>

    <main class="py-12 md:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-amber-50 shadow-md rounded-lg p-6 md:p-10">

                <h1 class="text-3xl md:text-4xl font-bold font-serif text-gray-900 mb-6 border-b-2 border-gray-200 pb-4">
                    हमारे बारे में
                </h1>

                <div class="prose prose-3xl max-w-none text-gray-800 space-y-6">
                    <p>
                        <strong>परिचय:</strong> द पावर पॉलिटिक्स की स्थापना का मूल उद्देश्य मात्र सूचना-प्रेषण तक सीमित न होकर, उसके गहन विश्लेषण तथा उस पर चल रहे विमर्श की संरचना और प्रकृति को समाज के समक्ष स्पष्ट रूप से प्रस्तुत करना है। यह मंच पत्रकारिता के नैतिक मूल्यों पर आधारित है, जहाँ तथ्यों को केंद्रीय आधार मानते हुए अकादमिक दृष्टिकोण से विवेचना की जाती है। साथ ही, प्रत्येक विमर्श को सकारात्मक ध्येय के साथ रचनात्मक परिप्रेक्ष्य में प्रस्तुत करना इस पहल की प्रमुख विशेषता है।
                    </p>
                    <p>
                        इन्हीं बौद्धिक और वैचारिक उद्देश्यों की पूर्ति हेतु, विगत दो दशक से सक्रिय पत्रकारो के समूह  ने इसकी शुरुआत की है। इस वैचारिक यात्रा में समय के साथ कई अन्य समानान्तर सोच रखने वाले विद्वानों और प्रबुद्धजनों की सहभागिता भी सुनिश्चित हुई है, जिससे यह मंच अधिक व्यापक और बहुआयामी स्वरूप ग्रहण कर सका है।
                    </p>
                </div>

            </div>
        </div>
    </main>

    <?php 
      // Includes the footer
      include '../news-api/includes/footer.php'; 
    ?>

</body>
</html>