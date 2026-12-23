// Report Template Generator Class
class ReportTemplates {
    static formatCurrency(amount) {
        return 'RM ' + amount.toLocaleString();
    }

    static getRevenueHTML(results, years) {
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        let tableRows = '';
        let totals = new Array(years.length).fill(0);

        months.forEach((month, idx) => {
            const vals = results.map((r, yi) => {
                const val = r.data && r.data[idx] ? r.data[idx].revenue : 0;
                totals[yi] += val;
                return val;
            });
            tableRows += `<tr><td style="padding: 10px; border: 1px solid #e5e5e5;">${month}</td>${vals.map(v => `<td style="padding: 10px; border: 1px solid #e5e5e5; text-align: right;">${this.formatCurrency(v)}</td>`).join('')}</tr>`;
        });
        tableRows += `<tr style="background: #f9f9f9; font-weight: 700;"><td style="padding: 10px; border: 1px solid #e5e5e5;">TOTAL</td>${totals.map(t => `<td style="padding: 10px; border: 1px solid #e5e5e5; text-align: right; color: #ff6b00;">${this.formatCurrency(t)}</td>`).join('')}</tr>`;

        return `
            <div style="margin-bottom: 30px;">
                <canvas id="modalRevenueChart" height="250"></canvas>
            </div>
            <h3 style="font-size: 14px; font-weight: 700; text-transform: uppercase; margin: 0 0 15px; color: #000;">3-Year Revenue Comparison</h3>
            <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
                <thead><tr style="background: #000; color: #fff;">
                    <th style="padding: 12px 10px; text-align: left;">Month</th>
                    ${years.map(y => `<th style="padding: 12px 10px; text-align: right;">${y}</th>`).join('')}
                </tr></thead>
                <tbody>${tableRows}</tbody>
            </table>`;
    }

    static getSalesHTML(statusData, productsData) {
        let productsHtml = productsData ? productsData.slice(0, 10).map((p, i) => `
            <tr>
                <td style="padding: 10px; border: 1px solid #e5e5e5;">${i + 1}</td>
                <td style="padding: 10px; border: 1px solid #e5e5e5;">${p.name}</td>
                <td style="padding: 10px; border: 1px solid #e5e5e5; text-align: right;">${p.total_quantity}</td>
                <td style="padding: 10px; border: 1px solid #e5e5e5; text-align: right; font-weight: 700;">${this.formatCurrency(p.total_sales)}</td>
            </tr>`).join('') : '<tr><td colspan="4" style="text-align: center; padding: 20px;">No data</td></tr>';

        return `
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
                <div><canvas id="modalOrderChart" height="200"></canvas></div>
                <div style="display: flex; flex-direction: column; justify-content: center;">
                    <h4 style="margin: 0 0 15px; font-size: 14px; font-weight: 700; text-transform: uppercase;">Order Status Summary</h4>
                    ${statusData ? statusData.map(s => `<div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #eee;"><span>${s.Label}</span><strong>${s.count}</strong></div>`).join('') : ''}
                </div>
            </div>
            <h3 style="font-size: 14px; font-weight: 700; text-transform: uppercase; margin: 0 0 15px; color: #000;">Top 10 Selling Products</h3>
            <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
                <thead><tr style="background: #000; color: #fff;">
                    <th style="padding: 12px 10px; text-align: left;">#</th>
                    <th style="padding: 12px 10px; text-align: left;">Product</th>
                    <th style="padding: 12px 10px; text-align: right;">Qty Sold</th>
                    <th style="padding: 12px 10px; text-align: right;">Revenue</th>
                </tr></thead>
                <tbody>${productsHtml}</tbody>
            </table>`;
    }

    static getInventoryHTML(lowStockData, categoryData) {
        let lowStockHtml = lowStockData ? lowStockData.map(item => `
            <tr style="color: ${item.quantity < 5 ? '#ff0000' : '#333'};">
                <td style="padding: 10px; border: 1px solid #e5e5e5;">${item.name}</td>
                <td style="padding: 10px; border: 1px solid #e5e5e5;">${item.variant || '-'}</td>
                <td style="padding: 10px; border: 1px solid #e5e5e5; text-align: right; font-weight: 700;">${item.quantity}</td>
            </tr>`).join('') : '<tr><td colspan="3" style="text-align: center; padding: 20px; color: green;">No low stock items!</td></tr>';

        let categoryHtml = categoryData ? categoryData.map(cat => `
            <div style="border: 1px solid #e5e5e5; padding: 15px; margin-bottom: 15px;">
                <h4 style="margin: 0 0 10px; font-size: 13px; font-weight: 700; color: #ff6b00; text-transform: uppercase;">${cat.category_name}</h4>
                ${cat.products.map((p, i) => `<div style="display: flex; justify-content: space-between; padding: 5px 0; font-size: 13px;"><span>${i + 1}. ${p.name}</span><strong>${this.formatCurrency(p.total_sales)}</strong></div>`).join('')}
            </div>`).join('') : '';

        return `
            <h3 style="font-size: 14px; font-weight: 700; text-transform: uppercase; margin: 0 0 15px; color: #ff0000;"><i class="fas fa-exclamation-triangle"></i> Low Stock Alerts</h3>
            <table style="width: 100%; border-collapse: collapse; font-size: 14px; margin-bottom: 30px;">
                <thead><tr style="background: #ff0000; color: #fff;">
                    <th style="padding: 12px 10px; text-align: left;">Product</th>
                    <th style="padding: 12px 10px; text-align: left;">Variant</th>
                    <th style="padding: 12px 10px; text-align: right;">Stock</th>
                </tr></thead>
                <tbody>${lowStockHtml}</tbody>
            </table>
            <h3 style="font-size: 14px; font-weight: 700; text-transform: uppercase; margin: 0 0 15px; color: #000;">Bestsellers by Category</h3>
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px;">${categoryHtml}</div>`;
    }

    static getUsersHTML(results, years) {
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        let tableRows = '';
        let totals = new Array(years.length).fill(0);

        months.forEach((month, idx) => {
            const vals = results.map((r, yi) => {
                const val = r.data && r.data[idx] ? r.data[idx].count : 0;
                totals[yi] += val;
                return val;
            });
            tableRows += `<tr><td style="padding: 10px; border: 1px solid #e5e5e5;">${month}</td>${vals.map(v => `<td style="padding: 10px; border: 1px solid #e5e5e5; text-align: right;">${v}</td>`).join('')}</tr>`;
        });
        tableRows += `<tr style="background: #f9f9f9; font-weight: 700;"><td style="padding: 10px; border: 1px solid #e5e5e5;">TOTAL</td>${totals.map(t => `<td style="padding: 10px; border: 1px solid #e5e5e5; text-align: right; color: #ff6b00;">${t}</td>`).join('')}</tr>`;

        return `
            <div style="margin-bottom: 30px;">
                <canvas id="modalUserChart" height="250"></canvas>
            </div>
            <h3 style="font-size: 14px; font-weight: 700; text-transform: uppercase; margin: 0 0 15px; color: #000;">3-Year User Registration</h3>
            <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
                <thead><tr style="background: #000; color: #fff;">
                    <th style="padding: 12px 10px; text-align: left;">Month</th>
                    ${years.map(y => `<th style="padding: 12px 10px; text-align: right;">${y}</th>`).join('')}
                </tr></thead>
                <tbody>${tableRows}</tbody>
            </table>`;
    }
}
