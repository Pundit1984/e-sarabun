// PDF Viewer with PDF.js
class PDFViewer {
    constructor() {
        this.pdfDoc = null;
        this.pageNum = 1;
        this.pageRendering = false;
        this.pageNumPending = null;
        this.scale = 1.5;
        this.canvas = null;
        this.ctx = null;
        this.currentPdfUrl = null;
        this.currentPdfTitle = null;
        
        this.initModal();
    }
    
    initModal() {
        // สร้าง Modal HTML
        const modalHTML = `
            <div id="pdf-modal" class="pdf-modal">
                <div class="pdf-modal-content">
                    <div class="pdf-modal-header">
                        <h2 id="pdf-modal-title" class="pdf-modal-title">คำสั่งคณะกรรมการพัฒนาระบบราชการจังหวัดภูเก็ต</h2>
                        <button class="pdf-close-btn" onclick="pdfViewer.close()">×</button>
                    </div>
                    
                    <div class="pdf-toolbar">
                        <div class="pdf-toolbar-group">
                            <button id="pdf-prev" onclick="pdfViewer.prevPage()">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                            <div class="pdf-page-info">
                                <input type="number" id="pdf-page-num" class="pdf-page-input" value="1" min="1" 
                                       onchange="pdfViewer.goToPage(this.value)">
                                <span>/</span>
                                <span id="pdf-page-count">0</span>
                            </div>
                            <button id="pdf-next" onclick="pdfViewer.nextPage()">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>
                        
                        <div class="pdf-toolbar-group">
                            <button onclick="pdfViewer.zoomOut()">
                                <i class="fas fa-search-minus"></i>
                            </button>
                            <select id="pdf-zoom" onchange="pdfViewer.setZoom(this.value)">
                                <option value="0.5">50%</option>
                                <option value="0.75">75%</option>
                                <option value="1">100%</option>
                                <option value="1.5" selected>150%</option>
                                <option value="2">200%</option>
                            </select>
                            <button onclick="pdfViewer.zoomIn()">
                                <i class="fas fa-search-plus"></i>
                            </button>
                        </div>
                        
                        <div class="pdf-toolbar-group">
                            <button onclick="pdfViewer.rotate(-90)">
                                <i class="fas fa-undo"></i>
                            </button>
                            <button onclick="pdfViewer.rotate(90)">
                                <i class="fas fa-redo"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="pdf-viewer-container">
                        <div class="pdf-canvas-wrapper">
                            <canvas id="pdf-canvas"></canvas>
                            <div id="pdf-loading" class="pdf-loading" style="display: none;">
                                <div class="pdf-loading-spinner"></div>
                                <div>กำลังโหลด...</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="pdf-modal-footer">
                        <button class="pdf-close-footer-btn" onclick="pdfViewer.close()">ปิด (Close)</button>
                        <button class="pdf-download-btn" onclick="pdfViewer.download()">
                            <i class="fas fa-download"></i>
                            ดาวน์โหลด (Download)
                        </button>
                    </div>
                </div>
            </div>
        `;
        
        // เพิ่ม Modal เข้าไปใน body
        document.body.insertAdjacentHTML('beforeend', modalHTML);
        
        // เก็บ reference
        this.modal = document.getElementById('pdf-modal');
        this.canvas = document.getElementById('pdf-canvas');
        this.ctx = this.canvas.getContext('2d');
        
        // ปิด modal เมื่อคลิกนอก content
        this.modal.addEventListener('click', (e) => {
            if (e.target === this.modal) {
                this.close();
            }
        });
        
        // ปิด modal ด้วย ESC key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.modal.classList.contains('active')) {
                this.close();
            }
        });
    }
    
    async open(pdfUrl, title = 'เอกสาร') {
        this.currentPdfUrl = pdfUrl;
        this.currentPdfTitle = title;
        
        // แสดง modal
        this.modal.classList.add('active');
        document.getElementById('pdf-modal-title').textContent = title;
        document.body.style.overflow = 'hidden';
        
        // แสดง loading
        this.showLoading();
        
        try {
            // โหลด PDF
            const loadingTask = pdfjsLib.getDocument(pdfUrl);
            this.pdfDoc = await loadingTask.promise;
            
            // อัพเดทจำนวนหน้า
            document.getElementById('pdf-page-count').textContent = this.pdfDoc.numPages;
            
            // แสดงหน้าแรก
            this.pageNum = 1;
            await this.renderPage(this.pageNum);
            
            this.hideLoading();
        } catch (error) {
            console.error('Error loading PDF:', error);
            alert('ไม่สามารถโหลดไฟล์ PDF ได้');
            this.close();
        }
    }
    
    close() {
        this.modal.classList.remove('active');
        document.body.style.overflow = '';
        
        // รีเซ็ตค่า
        if (this.pdfDoc) {
            this.pdfDoc.destroy();
            this.pdfDoc = null;
        }
        this.pageNum = 1;
        this.scale = 1.5;
        this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
    }
    
    showLoading() {
        document.getElementById('pdf-loading').style.display = 'flex';
    }
    
    hideLoading() {
        document.getElementById('pdf-loading').style.display = 'none';
    }
    
    async renderPage(num) {
        if (!this.pdfDoc) return;
        
        this.pageRendering = true;
        this.showLoading();
        
        try {
            const page = await this.pdfDoc.getPage(num);
            const viewport = page.getViewport({ scale: this.scale });
            
            this.canvas.height = viewport.height;
            this.canvas.width = viewport.width;
            
            const renderContext = {
                canvasContext: this.ctx,
                viewport: viewport
            };
            
            await page.render(renderContext).promise;
            
            this.pageRendering = false;
            this.hideLoading();
            
            // อัพเดท UI
            document.getElementById('pdf-page-num').value = num;
            document.getElementById('pdf-prev').disabled = (num <= 1);
            document.getElementById('pdf-next').disabled = (num >= this.pdfDoc.numPages);
            
            // ถ้ามีหน้าที่รอ render
            if (this.pageNumPending !== null) {
                this.renderPage(this.pageNumPending);
                this.pageNumPending = null;
            }
        } catch (error) {
            console.error('Error rendering page:', error);
            this.hideLoading();
            this.pageRendering = false;
        }
    }
    
    queueRenderPage(num) {
        if (this.pageRendering) {
            this.pageNumPending = num;
        } else {
            this.renderPage(num);
        }
    }
    
    prevPage() {
        if (this.pageNum <= 1) return;
        this.pageNum--;
        this.queueRenderPage(this.pageNum);
    }
    
    nextPage() {
        if (this.pageNum >= this.pdfDoc.numPages) return;
        this.pageNum++;
        this.queueRenderPage(this.pageNum);
    }
    
    goToPage(pageNumber) {
        const num = parseInt(pageNumber);
        if (num < 1 || num > this.pdfDoc.numPages) {
            document.getElementById('pdf-page-num').value = this.pageNum;
            return;
        }
        this.pageNum = num;
        this.queueRenderPage(this.pageNum);
    }
    
    setZoom(scale) {
        this.scale = parseFloat(scale);
        this.queueRenderPage(this.pageNum);
    }
    
    zoomIn() {
        if (this.scale >= 3) return;
        this.scale += 0.25;
        document.getElementById('pdf-zoom').value = this.scale;
        this.queueRenderPage(this.pageNum);
    }
    
    zoomOut() {
        if (this.scale <= 0.5) return;
        this.scale -= 0.25;
        document.getElementById('pdf-zoom').value = this.scale;
        this.queueRenderPage(this.pageNum);
    }
    
    rotate(degrees) {
        // TODO: Implement rotation
        alert('ฟังก์ชันหมุนจะพัฒนาในเวอร์ชันถัดไป');
    }
    
    download() {
        if (!this.currentPdfUrl) return;
        
        const link = document.createElement('a');
        link.href = this.currentPdfUrl;
        link.download = this.currentPdfTitle + '.pdf';
        link.target = '_blank';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
}

// สร้าง instance
let pdfViewer;

// เริ่มต้นเมื่อ DOM โหลดเสร็จ
document.addEventListener('DOMContentLoaded', function() {
    pdfViewer = new PDFViewer();
});

// ฟังก์ชันสำหรับเปิด PDF (ใช้จากภายนอก)
function openPDFViewer(pdfUrl, title) {
    if (!pdfViewer) {
        pdfViewer = new PDFViewer();
    }
    pdfViewer.open(pdfUrl, title);
}
