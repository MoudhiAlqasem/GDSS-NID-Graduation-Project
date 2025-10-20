from camel_tools.data.catalogue import get_catalogue
from camel_tools.data.downloader import HTTPDownloader

# الحصول على كاتالوج الموارد
catalogue = get_catalogue()

# تنزيل جميع الموارد المطلوبة
downloader = HTTPDownloader()
for resource in catalogue.resources():
    print(f"Downloading: {resource.identifier}")
    downloader.download(resource, overwrite=True)

print("تم تحميل جميع الموارد بنجاح!")
