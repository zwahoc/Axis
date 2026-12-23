function lineChart(canvasId, labels, data) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;

    try {
        if (canvas._axis_listeners) {
            canvas.removeEventListener('mousemove', canvas._axis_listeners.mousemove);
            canvas.removeEventListener('mouseleave', canvas._axis_listeners.mouseleave);
            canvas._axis_listeners = null;
        }
        canvas.style.cursor = 'default';
    } catch (e) { }

    const ctx = canvas.getContext('2d');

    const fixedHeight = 500;
    const parent = canvas.parentElement;
    if (parent) {
        const rect = parent.getBoundingClientRect();
        canvas.width = rect.width;
        canvas.height = fixedHeight ? fixedHeight : rect.height;
    }


    ctx.clearRect(0, 0, canvas.width, canvas.height);


    if (!Array.isArray(data) || data.length === 0) {
        return;
    }

    const padding = 40;
    const chartWidth = canvas.width - (padding * 2);
    const chartHeight = canvas.height - (padding * 2);

    const maxDataValue = Math.max.apply(null, data);
    const safeMax = (isFinite(maxDataValue) && maxDataValue > 0) ? maxDataValue : 1;


    const points = data.map((value, index) => {
        const x = padding + (index / (data.length - 1 || 1)) * chartWidth;
        const y = canvas.height - padding - (value / safeMax) * chartHeight;
        return { x, y, value, index };
    });

    const draw = function (hoverPoint) {
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        // Draw Axes
        ctx.beginPath();
        ctx.moveTo(padding, padding);
        ctx.lineTo(padding, canvas.height - padding);
        ctx.lineTo(canvas.width - padding, canvas.height - padding);
        ctx.strokeStyle = '#333';
        ctx.lineWidth = 1;
        ctx.stroke();

        // Draw Line
        ctx.beginPath();
        points.forEach((p, i) => {
            if (i === 0) ctx.moveTo(p.x, p.y);
            else ctx.lineTo(p.x, p.y);
        });
        ctx.strokeStyle = 'orange';
        ctx.lineWidth = 2;
        ctx.stroke();

        // Draw Points
        points.forEach(p => {
            ctx.beginPath();
            ctx.arc(p.x, p.y, 4, 0, Math.PI * 2);
            ctx.fillStyle = 'red';
            ctx.fill();
        });

        // Draw Labels
        ctx.fillStyle = 'black';
        ctx.font = '12px Arial';
        labels.forEach((label, index) => {
            const x = padding + (index / (labels.length - 1 || 1)) * chartWidth;
            const y = canvas.height - padding + 15;
            ctx.fillText(label, x - ctx.measureText(label).width / 2, y);
        });

        // Draw Tooltip (if hovering)
        if (hoverPoint) {
            const text = String(hoverPoint.value);
            ctx.font = '12px Arial';
            const paddingBox = 6;
            const textWidth = ctx.measureText(text).width;
            const boxWidth = textWidth + paddingBox * 2;
            const boxHeight = 20;

            let boxX = hoverPoint.x - boxWidth / 2;
            if (boxX < 0) boxX = 0;
            if (boxX + boxWidth > canvas.width) boxX = canvas.width - boxWidth;

            const boxY = hoverPoint.y - boxHeight - 8;

            ctx.fillStyle = 'rgba(0,0,0,0.75)';
            ctx.fillRect(boxX, boxY, boxWidth, boxHeight);
            ctx.fillStyle = '#fff';
            ctx.fillText(text, boxX + paddingBox, boxY + 14);
        }
    };

    const onMouseMove = function (e) {
        const rect = canvas.getBoundingClientRect();
        const scaleX = canvas.width / rect.width;
        const scaleY = canvas.height / rect.height;
        const x = (e.clientX - rect.left) * scaleX;
        const y = (e.clientY - rect.top) * scaleY;

        let nearest = null;
        let nearestDist = Infinity;
        for (let i = 0; i < points.length; i++) {
            const dx = x - points[i].x;
            const dy = y - points[i].y;
            const d = Math.sqrt(dx * dx + dy * dy);
            if (d < nearestDist) {
                nearestDist = d;
                nearest = points[i];
            }
        }

        if (nearest && nearestDist <= 20) {
            draw(nearest);
            canvas.style.cursor = 'pointer';
        } else {
            draw(null);
            canvas.style.cursor = 'default';
        }
    };

    const onMouseLeave = function () {
        draw(null);
        canvas.style.cursor = 'default';
    };

    canvas.addEventListener('mousemove', onMouseMove);
    canvas.addEventListener('mouseleave', onMouseLeave);
    canvas._axis_listeners = { mousemove: onMouseMove, mouseleave: onMouseLeave };

    draw(null);
}