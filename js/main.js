document.addEventListener('DOMContentLoaded', () => {
    const startDateInput = document.getElementById('start-date');
    const tableContainer = document.getElementById('shift-table-container');
    const shiftForm = document.getElementById('shift-form');
    const messageArea = document.getElementById('message-area');

    // ★ data-labelを使わないので、シンプルなテーブルHTMLを挿入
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

        // ★変更点1: 12/18開始の場合は21日(3週間)、それ以外は14日(2週間)
        const daysToShow = (startDateString === '2025-12-18') ? 21 : 14;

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
            if (typeof SPECIAL_DAYS_MAP !== 'undefined' && SPECIAL_DAYS_MAP.hasOwnProperty(dateStr)) {
                showRow = SPECIAL_DAYS_MAP[dateStr];
            } else {
                if (dayOfWeek === 2 || dayOfWeek === 3) {
                    showRow = false;
                }
            }

            if (showRow) {
                const dayOfWeekString = weekdays[dayOfWeek];

                // ★変更点2: 12/30, 12/31 の夜は入力不可にする
                let nightCellHtml = '<td class="shift-cell" data-shift-type="night"></td>';
                if (dateStr === '2025-12-30' || dateStr === '2025-12-31') {
                    // 入力できない見た目にする（クリック不可クラスとスタイル）
                    nightCellHtml = '<td class="shift-cell disabled-cell" data-shift-type="night" style="background-color: #f0f0f0; cursor: not-allowed; color: #999;">-</td>';
                }
                
                tableHtml += `
                    <tr data-date="${dateStr}">
                        <td>${month}/${day}</td>
                        <td>${dayOfWeekString}</td>
                        <td class="shift-cell" data-shift-type="day"></td>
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

    // テーブル内のクリックイベント（イベント委任）
    tableContainer.addEventListener('click', (e) => {
        
        // （1）セルのクリック（'○'の付け外し）
        if (e.target.classList.contains('shift-cell')) {
            // ★変更点3: disabled-cellクラス（12/30,31夜など）の場合は反応しない
            if (e.target.classList.contains('disabled-cell')) {
                return;
            }

            e.target.classList.toggle('selected');
            e.target.textContent = e.target.classList.contains('selected') ? '○' : '';
        }
        
        // （2）「コメント」ボタン、または「日付」セルのクリック
        const commentBtn = e.target.closest('.comment-btn');
        // :nth-child(1) は 1番目の <td> (日付セル) を意味します
        const dateCell = e.target.closest('td:nth-child(1)'); 

        if (commentBtn || dateCell) {
            const row = e.target.closest('tr'); 
            const commentInput = row.querySelector('.comment-input');
            const btn = row.querySelector('.comment-btn'); // (非表示でも)ボタンの状態は更新する
            const dateCellToUpdate = row.querySelector('td:nth-child(1)'); // ★日付セルのスタイルを更新するため
            
            const newComment = prompt('コメントを入力してください:', commentInput.value);
            
            if (newComment !== null) { 
                commentInput.value = newComment; 
                if (newComment.trim() !== '') {
                    btn.textContent = '修正'; 
                    btn.classList.add('filled');
                    dateCellToUpdate.classList.add('comment-filled'); // ★日付セルにクラス追加
                } else {
                    btn.textContent = '記入'; 
                    btn.classList.remove('filled');
                    dateCellToUpdate.classList.remove('comment-filled'); // ★日付セルからクラス削除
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
                // 夜セルの取得
                const nightCell = row.querySelector('[data-shift-type="night"]');
                // disabledでない、かつselectedの場合のみtrue
                const isNightChecked = nightCell && !nightCell.classList.contains('disabled-cell') && nightCell.classList.contains('selected');

                submissions.push({
                    date: row.dataset.date,
                    day_shift: row.querySelector('[data-shift-type="day"]').classList.contains('selected'),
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