<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>صفحة التقرير</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700&display=swap">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="Reports.css">
</head>
<body>
    <header class="header">
    <div> <a href="../GovermantPage/HomePageG.php" class="logo">GDSS-NID</a></div></header>
<div class="circle-container" id="circleButtonsContainer">
<button class="circle-button" onclick="window.location.href='../GovermantPage/manageComments.php'">
    <i class="fas fa-comments"></i><span>إدارة التعليقات</span></button>
            <button class="circle-button " onclick="window.location.href='../GovermantPage/Report.php?type=ministry'">
                <i class="fas fa-building"></i><span>إدارة تقارير الوزارة</span></button>
            <button class="circle-button" onclick="window.location.href='../GovermantPage/manageReports.php'">
                <i class="fas fa-file-alt"></i><span>إدارة التقارير الداخلية</span></button>
            <button class="circle-button" onclick="window.location.href='../GovermantPage/Report.php?type=external'">
                <i class="fas fa-globe"></i><span>إدارة التقارير الخارجية</span></button>
</div>
    <div class="time-filter-container">
    <label for="timeFilter" class="filter-label">فلتر زمني:</label>
    <select id="timeFilter" class="time-filter"></select>
</div>
    <div class="container" id="reportContent">
        <h1 id="reportHeader">تفاصيل التقرير</h1>
        <p id="reportDescription"></p>
        <div class="dashboard-container" id="dashboardMinistry" style="display: none;">
       <iframe title="GDSS-NID"
        src="https://app.powerbi.com/reportEmbed?reportId=af67f07e-0c06-4d82-a286-377afe65845e&autoAuth=true&ctid=9b0983eb-8f64-4ffe-a499-ddc57353b6a2&filterPaneEnabled=false&navContentPaneEnabled=false"
        frameborder="0" allowFullScreen="true"></iframe>
        </div>
        <div class="table-container">
        <table id="reportTable" style="display: table; width: 100%; margin-top: 20px;">
    <thead id="tableHead">
        <tr>
        <th id="actionsColumn">الإجراءات</th>
        <th id="dissatisfactionRateHeader">نسبة عدم الرضا</th>
            <th>
                <details>
                    <summary>عدد الأشخاص الغير راضين <span class="arrow">▼</span></summary>
                    <select id="negativeCountFilter" class="filter-select" onchange="applyFilters()">
                        <option value="">عشوائي</option>
                        <option value="asc">تصاعدي</option>
                        <option value="desc">تنازلي</option>
                    </select>
                </details>
            </th>
            <th id="populationHeader">إجمالي المقيمين </th>
            <th id="solutionColumn">الحل المقترح</th>
            <th id="implementingEntityHeader">
                <details>
                    <summary>الجهات الخارجية المنفذة <span class="arrow">▼</span></summary>
                    <select id="entityFilter" class="filter-select" onchange="applyFilters()">
                        <option value="">الكل</option>
                        <!-- سيتم تعبئة الخيارات من JavaScript -->
                    </select>
                </details>
            </th>
            <th>المشكلة</th>
            <th id="criterionHeader">
                <details>
                    <summary>المعيار <span class="arrow">▼</span></summary>
                    <select id="criterionFilter" class="filter-select" onchange="fetchFilteredData()">
                        <option value="">الكل</option>
                        <!-- سيتم تعبئة الخيارات من JavaScript -->
                    </select>
                </details>
            </th>
            <th id="implementingEntity">
                <details>
                    <summary>الجهة الداخلية المنفذة <span class="arrow">▼</span></summary>
                    <select id="internalEntityFilter" class="filter-select" onchange="applyFilters()">
                        <option value="">الكل</option>
                        <!-- سيتم تعبئة الخيارات من JavaScript -->
                    </select>
                </details>
            </th>
            <th>
                <details>
                    <summary>اسم الحي <span class="arrow">▼</span></summary>
                    <select id="neighborhoodFilter" class="filter-select" onchange="applyFilters()">
                        <option value="">الكل</option>
                        <!-- سيتم تعبئة الخيارات من JavaScript -->
                    </select>
                </details>
            </th>
            <th id="municipalityHeader">
                <details>
                    <summary>اسم البلدية <span class="arrow">▼</span></summary>
                    <select id="municipalityFilter" class="filter-select" onchange="applyFilters()">
                        <option value="">الكل</option>
                        <!-- سيتم تعبئة الخيارات من JavaScript -->
                    </select></details>
            </th>
        </tr>
    </thead>
    <tbody>
        <!-- سيتم تعبئة الصفوف ديناميكياً -->
    </tbody>
</table>
</div>
</div><div style="margin-top: 20px; display: flex; justify-content: center; align-items: center; gap: 20px;">
    <div class="footer-actions" id="reportActions">
        <button class="button" style="background: #ddd; color: #333;" onclick="redirectToManageReports()">
            <i class="fas fa-edit"></i> صياغة التقارير </button>
    </div>

    <div class="footer-actions" id="footerActions" style="display: block;">
        <button class="button pdf-button" onclick="exportPDF()">
            <i class="fas fa-file-pdf"></i> تحميل التقرير</button>
    </div>
</div>
<script>
  document.addEventListener("DOMContentLoaded", function () {
    const reportType = new URLSearchParams(window.location.search).get("type");
    const reportTitles = {
        ministry: "تقرير وزارة البلديات والإسكان", internal: "تقرير الجهات الداخلية",external: "تقرير الجهات الخارجية"};
    const reportDescriptions = {
    "ministry": "هذا التقرير صادر عن أمانة الرياض ويستند إلى البيانات التي تم جمعها بناءً على تقييمات سكان الأحياء. يهدف التقرير إلى تحليل التحديات التي تواجه الأحياء المختلفة وتقديم رؤية شاملة تساعد وزارة الشؤون البلدية والقروية والإسكان في تخصيص الموارد والميزانيات بشكل أكثر كفاءة لتعزيز جودة الحياة وتحقيق التنمية المستدامة.",
    "internal": "هذا التقرير صادر عن أمانة الرياض ويستند إلى البيانات التي تم جمعها بناءً على تقييمات سكان الأحياء. يحتوي التقرير على تفاصيل المشاكل التي تم رصدها في الأحياء المختلفة، بالإضافة إلى التوصيات المقترحة لمعالجتها. يُطلب من الجهات الداخلية المختصة المبادرة بتنفيذ الإجراءات اللازمة لضمان تحسين الخدمات العامة والبنية التحتية وتحقيق الأهداف التنموية بكفاءة وفعالية.",
    "external": "هذا التقرير صادر عن أمانة الرياض ويستند إلى البيانات التي تم جمعها بناءً على تقييمات سكان الأحياء. يحتوي التقرير على تفاصيل المشاكل التي تم رصدها في الأحياء المختلفة لتزويد الجهات المختصة بالمعلومات اللازمة لاتخاذ التدابير المناسبة، وذلك بهدف تحسين جودة الحياة والخدمات العامة في الأحياء."};
   
    const reportHeader = document.getElementById("reportHeader");
    const reportDescription = document.getElementById("reportDescription");
    const dashboardMinistry = document.getElementById("dashboardMinistry");
    const reportTable = document.getElementById("reportTable");
    const footerActions = document.getElementById("footerActions");
    const populationHeader = document.getElementById("populationHeader");
    const CriterionHeader = document.getElementById("CriterionHeader");
    const dissatisfactionRateHeader = document.getElementById("dissatisfactionRateHeader");
    const implementingEntityHeader = document.getElementById("implementingEntityHeader");
    const implementingEntity = document.getElementById("implementingEntity");
    const solutionColumn = document.getElementById("solutionColumn");
    const tableBody = document.querySelector("#reportTable tbody");
    const reportActions = document.getElementById("reportActions");
    const timeFilterContainer = document.querySelector(".time-filter-container");
    const municipalityHeader = document.getElementById("municipalityHeader");
     //Filter:
    const timeFilter = document.getElementById("timeFilter");
    const neighborhoodFilter = document.getElementById("neighborhoodFilter");
    const municipalityFilter = document.getElementById("municipalityFilter");
    const entityFilter = document.getElementById("entityFilter");
    const internalEntityFilter = document.getElementById("internalEntityFilter");
    const sortFilter = document.getElementById("negativeCountFilter");
    const criterionFilter = document.getElementById("criterionFilter");
    if (reportType in reportTitles) {
        reportHeader.textContent = reportTitles[reportType];
        reportDescription.textContent = reportDescriptions[reportType];
        if (reportType === "ministry") {
            dashboardMinistry.style.display = "block";
            reportTable.style.display = "none";
            footerActions.style.display = "none";
            reportActions.style.display = "none";
            if (timeFilterContainer) {
                timeFilterContainer.style.display = "none";
            }
        } else {
            dashboardMinistry.style.display = "none";
            reportTable.style.display = "table";
            footerActions.style.display = "block";
            if (reportType === "internal") {
                populationHeader.style.display = "none";
                dissatisfactionRateHeader.style.display = "none";
                implementingEntityHeader.style.display = "none";
                solutionColumn.style.display = "table-cell";
                reportActions.style.display = "block";
                implementingEntity.style.display = "table-cell";
            } else if (reportType === "external") {
                const actionsColumn = document.querySelectorAll("#actionsColumn, td:nth-child(6), th:nth-child(6)");
                reportActions.style.display = "none";
                municipalityHeader.style.display = "none";
                implementingEntity.style.display = "none";
                actionsColumn.forEach(col => col.style.display = "none");
                solutionColumn.style.display = "none";
                populationHeader.style.display = "table-cell";
                dissatisfactionRateHeader.style.display = "table-cell";
                implementingEntityHeader.style.display = "table-cell";
                if (CriterionHeader) {
                    CriterionHeader.style.display = "table-cell";
                } else {
                    console.error("Criterion Header element not found in the DOM.");
                }
            }
            fetch("getReportData.php?type=" + reportType)
                .then(response => response.json())
                .then(data => {
                    populateFilters(data);
                    displayTableData(data.data);
                })
                .catch(error => console.error("خطأ أثناء تحميل الفلاتر أو البيانات:", error));
        }
    } else {
        alert("نوع التقرير غير صالح.");
    }
    if (reportType === "internal") {
        const allOption = document.createElement("option");
        allOption.value = "";
        allOption.textContent = "الكل";
        timeFilter.appendChild(allOption);

        for (let month = 1; month <= 12; month++) {
            const option = document.createElement("option");
            option.value = month;
            option.textContent = `شهر ${month}`;
            timeFilter.appendChild(option);
        }
    } else if (reportType === "external") {
        const allOption = document.createElement("option");
        allOption.value = "";
        allOption.textContent = "الكل";
        timeFilter.appendChild(allOption);

        ["الربع الأول", "الربع الثاني", "الربع الثالث", "الربع الرابع"].forEach((quarter, index) => {
            const option = document.createElement("option");
            option.value = index + 1;
            option.textContent = quarter;
            timeFilter.appendChild(option);
        });
    }
    timeFilter.addEventListener("change", fetchFilteredData);
    neighborhoodFilter.addEventListener("change", fetchFilteredData);
    entityFilter.addEventListener("change", fetchFilteredData);
    sortFilter.addEventListener("change", fetchFilteredData);
    municipalityFilter.addEventListener("change", fetchFilteredData);
    internalEntityFilter.addEventListener("change", fetchFilteredData); 
    criterionFilter.addEventListener("change", fetchFilteredData);
 function fetchFilteredData() {
    const selectedNeighborhood = neighborhoodFilter.value;
    const selectedMunicipality = municipalityFilter.value;
    const selectedEntity = entityFilter.value;
    const selectedSort = sortFilter.value;
    const selectedTime = timeFilter.value;
    const selectedInternalEntity = internalEntityFilter.value; 
    const selectedCriterion = criterionFilter.value;
    console.log({
        neighborhood: selectedNeighborhood,
        municipality: selectedMunicipality,
        entity: selectedEntity,
        internalEntities: selectedInternalEntity, 
        sort: selectedSort,
        time: selectedTime,
        criterion: selectedCriterion
    });
    fetch(`getReportData.php?type=${reportType}&neighborhood=${selectedNeighborhood}&municipality=${selectedMunicipality}&entity=${selectedEntity}&internalEntities=${selectedInternalEntity}&sort=${selectedSort}&timeFilter=${selectedTime}&criterion=${selectedCriterion}`)
        .then(response => response.json())
        .then(data => {
            console.log('Response Data:', data); 
            displayTableData(data.data);
        })
        .catch(error => {
            console.error("خطأ أثناء تحميل البيانات:", error);
            tableBody.innerHTML = `
                <tr>
                    <td colspan="7" style="text-align: center; color: red;">حدث خطأ أثناء تحميل البيانات</td>
                </tr>`;
        });
}
    function populateFilters(data) {
        neighborhoodFilter.innerHTML = '<option value="">الكل</option>';
        data.neighborhoods.forEach(neighborhood => {
            const option = document.createElement("option");
            option.value = neighborhood;
            option.textContent = neighborhood;
            neighborhoodFilter.appendChild(option);
        });
        municipalityFilter.innerHTML = '<option value="">الكل</option>';
        data.municipalities.forEach(municipality => {
            const option = document.createElement("option");
            option.value = municipality;
            option.textContent = municipality;
            municipalityFilter.appendChild(option);
        });
        entityFilter.innerHTML = '<option value="">الكل</option>';
        data.entities.forEach(entity => {
            const option = document.createElement("option");
            option.value = entity;
            option.textContent = entity;
            entityFilter.appendChild(option);
        });
        internalEntityFilter.innerHTML = '<option value="">الكل</option>';
            data.internalEntities.forEach(internalEntities => {
                const option = document.createElement("option");
                option.value = internalEntities;
                option.textContent = internalEntities;
                internalEntityFilter.appendChild(option);
            });
            const criterionFilter = document.getElementById("criterionFilter");
            criterionFilter.innerHTML = '<option value="">الكل</option>';
            data.criterions.forEach(criterion => {
                const option = document.createElement("option");
                option.value = criterion;
                option.textContent = criterion;
                criterionFilter.appendChild(option);
            });
    }
    function displayTableData(data) {
        tableBody.innerHTML = "";
        if (data.length === 0) {
            const noDataMessage = document.createElement("tr");
            noDataMessage.innerHTML = `
                <td colspan="7" style="text-align: center; color: red;">لا توجد بيانات لعرضها</td>`;
            tableBody.appendChild(noDataMessage);
        } else {
            data.forEach(row => {
                const dissatisfactionRate = row.population && row.negative_count
                    ? ((row.negative_count / row.population) * 100).toFixed(2)
                    : "غير متوفر";
                const tr = document.createElement("tr");
                tr.setAttribute("data-id", row.id || "");
                if (reportType === "internal") {
                    tr.innerHTML = `
                        <td>
                            <button class="edit-btn" onclick="editRow(${row.id || 'null'})">تعديل</button>
                            <button class="delete-btn" onclick="deleteRow(${row.id || 'null'})">حذف</button>
                        </td>
                        <td>${row.negative_count || "غير متوفر"}</td>
                        <td>${row.solution || "غير متوفر"}</td>
                        <td>${row.issue || "غير متوفر"}</td>
                        <td>${row.criterion || "غير متوفر"}</td> 
                        <td>${row.implementing_entity || "غير متوفر"}</td> 
                        <td>${row.neighborhood || "غير متوفر"}</td>
                        <td>${row.municipality || "غير متوفر"}</td> `;
                } else {
                    tr.innerHTML = `
                        <td>${row.dissatisfaction_rate || "غير متوفر"}%</td> 
                        <td>${row.negative_count || "غير متوفر"}</td> 
                        <td>${row.total_ratings || "غير متوفر"}</td> 
                        <td>${row.implementingEntity || "غير متوفر"}</td>
                        <td>${row.issue || "غير متوفر"}</td>
                        <td>${row.criterion || "غير متوفر"}</td> 
                        <td>${row.neighborhood || "غير متوفر"}</td>`; }
                tableBody.appendChild(tr);
            });
        }
    }
});
function exportPDF() {
    const element = document.querySelector(".container");
    const filterElements = document.querySelectorAll(".time-filter-container, .filter-select, .edit-btn, .delete-btn");
    const actionsColumn = document.querySelectorAll("#actionsColumn, td:nth-child(1), th:nth-child(1)");
    const spanElements = document.querySelectorAll("span"); 
    spanElements.forEach(el => el.style.display = "none");
    filterElements.forEach(el => el.style.display = "none");
    if (new URLSearchParams(window.location.search).get("type") === "internal") {
        actionsColumn.forEach(el => el.style.display = "none");
    }
    const tableElements = element.querySelectorAll("table, th, td");
    tableElements.forEach(el => {
        el.style.fontFamily = "'Times New Roman', serif"; 
        el.style.fontSize = "11px"; 
        el.style.lineHeight = "1.5";
    });
    const headerElements = document.querySelectorAll("th,summary");
    headerElements.forEach(el => {
        el.style.fontFamily = "'Times New Roman', serif"; 
        el.style.fontSize = "12px"; 
        el.style.fontWeight = "bold";
        el.style.lineHeight = "1.5"; 
    });
const logo = document.createElement("img");
logo.src = "../image/logoRiyadh.png"; 
logo.style.position = "absolute";
logo.style.top = "-5px"; 
logo.style.left = "60px"; 
logo.style.width = "110px";
logo.style.height = "110px";
logo.style.zIndex = "10"; 
element.appendChild(logo);
    const header = document.getElementById("reportHeader");
    const description = document.getElementById("reportDescription");
    header.style.fontFamily = "'Times New Roman', serif";
    header.style.fontSize = "24px";
    header.style.fontWeight = "bold";
    description.style.fontFamily = "'Times New Roman', serif";
    description.style.fontSize = "14px";
    description.style.lineHeight = "1.6";
    element.style.border = "2px solid #032F30";
    element.style.padding = "5px";
    const footer = document.createElement("div");
    footer.style.textAlign = "center";
    footer.style.marginTop = "10px";
    footer.style.fontFamily = "'Times New Roman', serif";
    footer.style.fontSize = "8px";
    footer.innerHTML = `تاريخ إنشاء التقرير: ${new Date().toLocaleDateString("ar-SA")}`;
    element.appendChild(footer);
    const options = {
        margin: [0, 0, 0, 0],
        filename: 'report.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: {
            scale: 3,
            useCORS: true,
            scrollX: 0,
            scrollY: 0
        },
        jsPDF: {
            unit: 'mm',
            format: 'a4',
            orientation: 'portrait',
            putOnlyUsedFonts: true
        }
    };
    html2pdf()
        .set(options)
        .from(element)
        .save()
        .finally(() => {
            filterElements.forEach(el => el.style.display = "");
            if (new URLSearchParams(window.location.search).get("type") === "internal") {
                actionsColumn.forEach(el => el.style.display = "");
            }
            spanElements.forEach(el => el.style.display = ""); 
            tableElements.forEach(el => {
                el.style.fontFamily = ""; 
                el.style.fontSize = ""; 
                el.style.lineHeight = "";
            });
            headerElements.forEach(el => {
                el.style.fontFamily = "";
                el.style.fontSize = ""; 
                el.style.fontWeight = ""; 
                el.style.lineHeight = ""; 
            });
            header.style.fontFamily = "";
            header.style.fontSize = "";
            header.style.fontWeight = "";
            description.style.fontFamily = "";
            description.style.fontSize = "";
            description.style.lineHeight = "";
            element.style.border = ""; 
            element.style.padding = ""; 
            footer.remove();
            logo.remove(); 
        });
}
function redirectToManageReports() {
    window.location.href = 'manageReports.php';
}
function editRow(id) {
    const modal = document.createElement('div');
    modal.className = 'modal';
    modal.innerHTML = `
      <div class="modal-content">
        <button class="close-button" onclick="document.body.removeChild(this.parentElement.parentElement)">X</button>
        <h3 style="text-align: center;">تعديل البيانات</h3>
        <label>المشكلة:</label>
        <textarea id="editIssueText"></textarea>
        <label>الحل:</label>
        <textarea id="editSolutionText"></textarea>
        <label>الجهة المنفذة:</label>
        <select id="editImplementingEntity">
                <option value="" disabled selected>اختر الجهة المنفذة...</option>
                <option value="الاصحاح البيئي">الاصحاح البيئي</option>
                <option value="إدارة المشروعات الخدمية"> إدارة المشروعات الخدمية</option>
                <option value="إدارة التشغيل والصيانة">إدارة التشغيل والصيانة</option>
                <option value="البلديات">البلديات</option> 
        </select>
        <div>
            <button id="saveEditButton">حفظ</button>
        </div>
      </div> `;
    document.body.appendChild(modal);
    modal.style.display = 'flex';
    const row = document.querySelector(`tr[data-id="${id}"]`);
    if (row) {
        const issueText = row.cells[3].textContent.trim(); 
        const solutionText = row.cells[2].textContent.trim();
        const implementingEntity = row.cells[4]?.textContent.trim(); 
        document.getElementById('editIssueText').value = issueText;
        document.getElementById('editSolutionText').value = solutionText;
        if (implementingEntity) {
            const dropdown = document.getElementById('editImplementingEntity');
            for (const option of dropdown.options) {
                if (option.textContent === implementingEntity) {
                    option.selected = true;
                    break;
                }
            }
        }
    }
    document.getElementById('saveEditButton').addEventListener('click', () => {
        const updatedIssue = document.getElementById('editIssueText').value;
        const updatedSolution = document.getElementById('editSolutionText').value;
        const selectedEntity = document.getElementById('editImplementingEntity').value;
        if (!updatedIssue || !updatedSolution || !selectedEntity) {
            alert('يرجى ملء جميع الحقول.');
            return;
        }
        fetch('getReportData.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                id: id,
                issue: updatedIssue,
                solution: updatedSolution,
                entity: selectedEntity
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                row.cells[3].textContent = updatedIssue; 
                row.cells[2].textContent = updatedSolution; 
                row.cells[5].textContent = selectedEntity;
            } else {
                alert('حدث خطأ أثناء التعديل: ' + data.message); }
        })
        .catch(error => {
            console.error('خطأ:', error);
            alert('تعذر تعديل البيانات. يرجى المحاولة مرة أخرى.');
        })
        .finally(() => {
            document.body.removeChild(modal);
        });
    });
}
function deleteRow(id) {
    const row = document.querySelector(`tr[data-id="${id}"]`);
    const issueText = row ? row.cells[3].textContent.trim() : "لم يتم العثور على المشكلة";
    const modal = document.createElement('div');
    modal.className = 'modal';
    modal.innerHTML = `
        <div class="modal-content">
            <h3>تأكيد الحذف</h3>
            <p style="font-weight: bold;">المشكلة:</p>
            <p style="color: red; font-weight: bold;">${issueText}</p>
            <p>هل أنت متأكد أنك تريد حذف هذه المشكلة؟</p>
            <div class="modal-actions">
                <button id="confirmDelete" class="confirm-button"> حذف</button>
                <button id="cancelDelete" class="cancel-button"> إلغاء</button>
            </div>
        </div>`;
    document.body.appendChild(modal);
    modal.style.display = 'flex';
    document.getElementById('confirmDelete').addEventListener('click', () => {
        fetch('getReportData.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'delete', id: id })
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (row) {
                        row.style.display = "none"; 
                    }
                } else {
                    alert('حدث خطأ أثناء الحذف: ' + data.message);
                }
            })
            .catch(error => {
                console.error('خطأ:', error);
                alert('تعذر حذف الصف. يرجى المحاولة مرة أخرى.');
            })
            .finally(() => {
                document.body.removeChild(modal);
            });
    });
    document.getElementById('cancelDelete').addEventListener('click', () => {
        document.body.removeChild(modal);
    });
}</script></body></html>