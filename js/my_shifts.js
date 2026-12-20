document.addEventListener('DOMContentLoaded', () => {
    const startDateInput = document.getElementById('start-date-my-shifts');
    const tableContainer = document.getElementById('my-shifts-table-container');

    startDateInput.valueAsDate = new Date();
    loadMyShiftData(startDateInput.value);

    startDateInput.addEventListener('change', () => {
        loadMyShiftData(startDateInput.value);
    });

    // データ読み込み関数
    function loadMyShiftData(startDateString) {
        if (!startDateString) return;

        fetch(`api/get_my_shifts.php?start_date=${startDateString}`)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    tableContainer.innerHTML = `<p style="color:red;">${data.error}</p>`;
                    return;
                }
                generateMyShiftTable(startDateString, data);
            })
            .catch(err => {
                tableContainer.innerHTML = `<p style="color:red;">通信エラー: ${err.message}</p>`;
            });
    }

    // テーブル生成関数
    function generateMyShiftTable(startDateString, shiftData) {
        let tableHtml = `
            <table class="shift-table">
                <thead>
                    <tr>
                        <th>日付</th>
                        <th>曜日</th>
                        <th>昼</th>
                        <th>夜</th>
                    </tr>
                </thead>
                <tbody>
        `;
        
        const weekdays = ['日', '月', '火', '水', '木', '金', '土'];
        let currentDate = new Date(startDateString);
        let firstThursdayFound = false;

        const configuredEndDate = SUBMISSION_PERIODS_MAP[startDateString];
        const daysToShow = configuredEndDate
            ? Math.floor((Date.parse(configuredEndDate) - Date.parse(startDateString)) / 86400000) + 1
            : 14;

        for (let i = 0; i < daysToShow; i++) {
            const dayOfWeek = currentDate.getDay();
            const year = currentDate.getFullYear();
            const month = (currentDate.getMonth() + 1).toString().padStart(2, '0');
            const day = currentDate.getDate().toString().padStart(2, '0');
            const dateStr = `${year}-${month}-${day}`; 

            if (dayOfWeek === 4) {
                if (firstThursdayFound) {
                    tableHtml += `<tr class="holiday-gap-row"><td colspan="4"></td></tr>`;
                }
                firstThursdayFound = true;
            }

            let showRow = true;
            if (SPECIAL_DAYS_MAP.hasOwnProperty(dateStr)) {
                showRow = SPECIAL_DAYS_MAP[dateStr];
            } else {
                if (dayOfWeek === 2 || dayOfWeek === 3) {
                    showRow = false;
                }
            }

            if (showRow) {
                const dayOfWeekString = weekdays[dayOfWeek];
                const myShift = shiftData[dateStr] || { day: false, night: false, comment: '' };

                // コメントがあれば日付セルに色を付ける
                const dateCellClass = myShift.comment ? 'comment-filled' : '';

                tableHtml += `
                    <tr data-date="${dateStr}">
                        <td class="${dateCellClass}" title="${escapeHTML(myShift.comment || '')}">${month}/${day}</td>
                        <td>${dayOfWeekString}</td>
                        <td class="shift-cell">${myShift.day ? '○' : ''}</td>
                        <td class="shift-cell">${myShift.night ? '○' : ''}</td>
                    </tr>
                `;
            }
            currentDate.setDate(currentDate.getDate() + 1);
        }
        tableHtml += `</tbody></table>`;
        tableContainer.innerHTML = tableHtml;
    }

    function escapeHTML(str) {
        return str.replace(/[&<>"']/g, function(match) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[match];
        });
    }
});