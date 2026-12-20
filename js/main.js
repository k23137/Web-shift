document.addEventListener('DOMContentLoaded', () => {
    const startDateInput = document.getElementById('start-date');
    const tableContainer = document.getElementById('shift-table-container');
    const shiftForm = document.getElementById('shift-form');
    const messageArea = document.getElementById('message-area');

    // テーブル初期化
    tableContainer.innerHTML = ''; 

    startDateInput.valueAsDate = new Date();
    generateShiftTable(startDateInput.value);

    startDateInput.addEventListener('change', () => {
        generateShiftTable(startDateInput.value);
    });

    // テーブル生成関数
    function generateShiftTable(startDateString) {
        if (!startDateString) return;

        let tableHtml = `
            <table class="shift-table">
                <thead>
                    <tr>
                        <th>日付</th>
                        <th>曜日</th>
                        <th>昼</th>
                        <th>夜</th>
                        <th>コメント</th>
                    </tr>
                </thead>
                <tbody>
        `;
        
        const weekdays = ['日', '月', '火', '水', '木', '金', '土'];
        let currentDate = new Date(startDateString);
        let firstThursdayFound = false;

        // 管理者が3週間に設定した開始日のみ21日、それ以外は従来どおり14日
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
                    tableHtml += `<tr class="holiday-gap-row"><td colspan="5"></td></tr>`;
                }
                firstThursdayFound = true;
            }

            let showRow = true;
            let openingPeriod = 'all';
            if (typeof SPECIAL_DAYS_MAP !== 'undefined' && SPECIAL_DAYS_MAP.hasOwnProperty(dateStr)) {
                const setting = SPECIAL_DAYS_MAP[dateStr];
                // 旧形式（true/false）のデータにも対応
                if (typeof setting === 'object' && setting !== null) {
                    showRow = Boolean(setting.is_open);
                    openingPeriod = setting.opening_period || 'all';
                } else {
                    showRow = Boolean(setting);
                }
            } else if (dayOfWeek === 2 || dayOfWeek === 3) {
                showRow = false;
            }

            if (showRow) {
                const dayOfWeekString = weekdays[dayOfWeek];

                const dayAvailable = openingPeriod !== 'night';
                const nightAvailable = openingPeriod !== 'day' && dateStr !== '2025-12-31';
                const disabledStyle = 'background-color: #f0f0f0; cursor: not-allowed; color: #999;';
                const dayCellHtml = dayAvailable
                    ? '<td class="shift-cell" data-shift-type="day"></td>'
                    : `<td class="shift-cell disabled-cell" data-shift-type="day" style="${disabledStyle}" title="夜のみ営業">-</td>`;
                const nightCellHtml = nightAvailable
                    ? '<td class="shift-cell" data-shift-type="night"></td>'
                    : `<td class="shift-cell disabled-cell" data-shift-type="night" style="${disabledStyle}" title="昼のみ営業">-</td>`;
                
                tableHtml += `
                    <tr data-date="${dateStr}">
                        <td>${month}/${day}</td>
                        <td>${dayOfWeekString}</td>
                        ${dayCellHtml}
                        ${nightCellHtml}
                        <td>
                            <button type="button" class="comment-btn">記入</button>
                            <input type="hidden" class="comment-input" value="">
                        </td>
                    </tr>
                `;
            }
            
            currentDate.setDate(currentDate.getDate() + 1);
        }
        tableHtml += `</tbody></table>`;
        
        tableContainer.innerHTML = tableHtml;
    }

    // テーブル内のクリックイベント
    tableContainer.addEventListener('click', (e) => {
        
        // （1）セルのクリック
        if (e.target.classList.contains('shift-cell')) {
            // 営業していない時間帯はクリック無効
            if (e.target.classList.contains('disabled-cell')) {
                return;
            }

            e.target.classList.toggle('selected');
            e.target.textContent = e.target.classList.contains('selected') ? '○' : '';
        }
        
        // （2）「コメント」ボタン、または「日付」セルのクリック
        const commentBtn = e.target.closest('.comment-btn');
        const dateCell = e.target.closest('td:nth-child(1)'); 

        if (commentBtn || dateCell) {
            const row = e.target.closest('tr'); 
            const commentInput = row.querySelector('.comment-input');
            const btn = row.querySelector('.comment-btn'); 
            const dateCellToUpdate = row.querySelector('td:nth-child(1)'); 
            
            const newComment = prompt('コメントを入力してください:', commentInput.value);
            
            if (newComment !== null) { 
                commentInput.value = newComment; 
                if (newComment.trim() !== '') {
                    btn.textContent = '修正'; 
                    btn.classList.add('filled');
                    dateCellToUpdate.classList.add('comment-filled'); 
                } else {
                    btn.textContent = '記入'; 
                    btn.classList.remove('filled');
                    dateCellToUpdate.classList.remove('comment-filled'); 
                }
            }
        }
    });

    // （3）フォーム送信時の処理
    shiftForm.addEventListener('submit', (e) => {
        e.preventDefault(); 
        const rows = tableContainer.querySelectorAll('tbody tr');
        const submissions = [];
        rows.forEach(row => {
            if (row.dataset.date) {
                const dayCell = row.querySelector('[data-shift-type="day"]');
                const nightCell = row.querySelector('[data-shift-type="night"]');
                const isDayChecked = dayCell && !dayCell.classList.contains('disabled-cell') && dayCell.classList.contains('selected');
                const isNightChecked = nightCell && !nightCell.classList.contains('disabled-cell') && nightCell.classList.contains('selected');

                submissions.push({
                    date: row.dataset.date,
                    day_shift: isDayChecked,
                    night_shift: isNightChecked,
                    comment: row.querySelector('.comment-input').value
                });
            }
        });
        fetch('api/submit_shift.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(submissions)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                messageArea.textContent = 'シフトを提出しました！';
                messageArea.style.color = 'green';
            } else {
                messageArea.textContent = 'エラー: ' + (data.error || '不明なエラー'); 
                messageArea.style.color = 'red';
            }
        })
        .catch(err => {
            messageArea.textContent = '通信エラーが発生しました: ' + err.message;
            messageArea.style.color = 'red';
        });
    });
});