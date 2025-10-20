from flask import Flask, request, jsonify
from camel_tools.sentiment import SentimentAnalyzer

# إعداد Flask
app = Flask(__name__)

# تحميل نموذج تحليل المشاعر
analyzer = SentimentAnalyzer.pretrained()

# دالة لتصنيف النصوص
def classify_comment(comment):
    try:
        # التحقق من أن النص غير فارغ
        if not comment.strip():
            return "Neutral", 0.0  # افتراض أن النص محايد

        # تحليل النص
        results = analyzer.predict(comment)
        result = results[0]  # نأخذ النتيجة الأولى

        # استخراج التصنيف والنسبة
        label = "Positive" if result == "positive" else "Negative"
        return label, 1.0  # CAMeL لا يوفر نسب (لذلك افتراض النسبة 1.0)
    except Exception as e:
        return str(e), 0.0

# API لتصنيف النصوص
@app.route('/classify', methods=['POST'])
def classify():
    try:
        # استلام البيانات من الطلب
        data = request.json
        comment = data.get("comment", "")

        # التحقق من وجود النص
        if not comment:
            return jsonify({"error": "No comment provided"}), 400

        # تصنيف النص
        label, score = classify_comment(comment)
        return jsonify({
            "sentiment": label,
            "score": score,
            "comment": comment
        })
    except Exception as e:
        return jsonify({"error": f"An error occurred: {str(e)}"}), 500

# تشغيل السيرفر
if __name__ == "__main__":
    app.run(host="0.0.0.0", port=5000)
