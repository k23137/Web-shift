document.addEventListener('DOMContentLoaded', () => {
    const startDateInput = document.getElementById('start-date');
    const tableContainer = document.getElementById('shift-table-container');
    const shiftForm = document.getElementById('shift-form');
    const messageArea = document.getElementById('message-area');

    startDateInput.valueAsDate = new Date();
    generateShiftTable(startDateInput.value);

    startDateInput.addEventListener('change', () => {
        generateShiftTable(startDateInput.value);
    });

    // テーブル生成関数
    function generateShiftTable(startDateString) {
        if (!startDateString) return;

        // ★ `data-label` が不要になったため、テーブル生成ロジックをシンプルに戻す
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

        for (let i = 0; i < 14; i++) {
            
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
            if (SPECIAL_DAYS_MAP.hasOwnProperty(dateStr)) {
                showRow = SPECIAL_DAYS_MAP[dateStr];
            } else {
                if (dayOfWeek === 2 || dayOfWeek === 3) {
                    showRow = false;
                }
            }

            if (showRow) {
                const dayOfWeekString = weekdays[dayOfWeek];
                
                // ★ data-label を削除したシンプルなHTML
                tableHtml += `
                    <tr data-date="${dateStr}">
                        <td>${month}/${day}</td>
                        <td>${dayOfWeekString}</td>
                        <td class="shift-cell" data-shift-type="day"></td>
                        <td class="shift-cell" data-shift-type="night"></td>
                        <td>
                            <button type="button" class="comment-btn">記入</button>
                            <input type="hidden" class="comment-input" value="">
                        </td>
                    </tr>
                `;
            }
            
            currentDate.setDate(currentDate.getDate() + 1);
        }
        tableHtml += `</tbody></table>`; // <table>で閉じる
        
        tableContainer.innerHTML = tableHtml;
    }

    // テーブル内のクリックイベント
    // （※「日付」セルをクリックするロジックを削除し、元の「コメントボタン」クリックのみに戻す）
    tableContainer.addEventListener('click', (e) => {
        
        if (e.target.classList.contains('shift-cell')) {
            e.target.classList.toggle('selected');
            e.target.textContent = e.target.classList.contains('selected') ? '○' : '';
        }
        
        // ★ クリック判定を .comment-btn のみに戻す
        if (e.target.classList.contains('comment-btn')) {
            const row = e.target.closest('tr'); 
            const commentInput = row.querySelector('.comment-input'); 
            const newComment = prompt('コメントを入力してください:', commentInput.value);
            
            if (newComment !== null) { 
                commentInput.value = newComment; 
                if (newComment.trim() !== '') {
                    e.target.textContent = '修正'; 
                    e.target.classList.add('filled'); 
                } else {
                    e.target.textContent = '記入'; 
                    e.target.classList.remove('filled');
                }
            }
        }
    });

    // フォーム送信時の処理
    shiftForm.addEventListener('submit', (e) => {
        e.preventDefault(); 
        const rows = tableContainer.querySelectorAll('tbody tr');
        const submissions = [];

        rows.forEach(row => {
            if (row.dataset.date) {
                submissions.push({
                    date: row.dataset.date,
                    day_shift: row.querySelector('[data-shift-type="day"]').classList.contains('selected'),
                    night_shift: row.querySelector('[data-shift-type="night"]').classList.contains('selected'),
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
                messageArea.textContent = 'エラー: ' + data.error; 
                messageArea.style.color = 'red';
            }
        })
        .catch(err => {
            messageArea.textContent = '通信エラーが発生しました: ' + err.message;
            messageArea.style.color = 'red';
        });
    });
});