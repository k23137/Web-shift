document.addEventListener('DOMContentLoaded', () => {
    // ★ 管理者ページであることを示すクラスを body に追加
    document.body.classList.add('admin-page');

    const startDateInput = document.getElementById('start-date-admin');
    const tableContainer = document.getElementById('admin-table-container');

    const modal = document.getElementById('comment-modal');
    const modalTitle = document.getElementById('comment-modal-title');
    const modalBody = document.getElementById('comment-modal-body');
    const modalClose = document.getElementById('comment-modal-close');

    startDateInput.valueAsDate = new Date();
    loadAdminData(startDateInput.value);

    startDateInput.addEventListener('change', () => {
        loadAdminData(startDateInput.value);
    });

    modalClose.addEventListener('click', () => modal.style.display = 'none');

    // (1) データ読み込み関数
    function loadAdminData(startDateString) {
        if (!startDateString) return;
        fetch(`api/get_admin_data.php?start_date=${startDateString}`)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    tableContainer.innerHTML = `<p style="color:red;">${data.error}</p>`;
                    return;
                }
                generateAdminTable(startDateString, data);
            })
            .catch(err => {
                tableContainer.innerHTML = `<p style="color:red;">通信エラー: ${err.message}</p>`;
            });
    }

    // (2) 管理者テーブル生成
    function generateAdminTable(startDateString, shiftData) {
        // ★ data-label が不要になったため、テーブル生成ロジックをシンプルに戻す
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
                const dailyData = shiftData[dateStr] || { day: [], night: [] };
                
                // ★ data-label を削除したシンプルなHTML
                tableHtml += `
                    <tr data-date="${dateStr}">
                        <td>${month}/${day}</td>
                        <td>${dayOfWeekString}</td>
                        <td class="admin-cell">${formatNames(dailyData.day)}</td>
                        <td class="admin-cell">${formatNames(dailyData.night)}</td>
                        <td class="admin-cell">${formatNames(dailyData.comment_only || [], true)}</td>
                    </tr>
                `;
            }
            currentDate.setDate(currentDate.getDate() + 1);
        }
        tableHtml += `</tbody></table>`;
        tableContainer.innerHTML = tableHtml;
    }

    // (3) 氏名リストをHTMLにフォーマットする関数
    // ★ コメントのみ(isCommentOnly)の場合の処理を追加
    function formatNames(entries, isCommentOnly = false) {
        if (!entries || entries.length === 0) return '';
        return entries.map(entry => {
            const hasComment = entry.comment && entry.comment.trim() !== '';
            const className = hasComment ? 'has-comment' : '';
            const displayName = isCommentOnly ? `${entry.name} (コメントのみ)` : entry.name;
            
            return `<span class="${className}" 
                          data-name="${escapeHTML(entry.name)}" 
                          data-comment="${escapeHTML(entry.comment || '')}">
                      ${escapeHTML(displayName)}
                    </span>`;
        }).join('');
    }

    function escapeHTML(str) {
        return str.replace(/[&<>"']/g, function(match) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            }[match];
        });
    }

    // (4) コメントクリックでモーダル表示
    tableContainer.addEventListener('click', (e) => {
        const target = e.target.closest('span.has-comment');
        if (target) {
            const date = target.closest('tr').dataset.date;
            modalTitle.textContent = `${date} - ${target.dataset.name} さんのコメント`;
            modalBody.textContent = target.dataset.comment;
            modal.style.display = 'block';
        }
    });
});