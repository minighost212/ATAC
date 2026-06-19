#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Script để format CSS từ dạng minified sang dạng dễ đọc
"""

import re
import os

def format_css(input_file, output_file):
    """
    Format CSS từ dạng minified sang dạng dễ đọc
    """
    print(f"Đang đọc file: {input_file}")
    
    try:
        with open(input_file, 'r', encoding='utf-8') as f:
            css_content = f.read()
    except Exception as e:
        print(f"Lỗi khi đọc file: {e}")
        return False
    
    print("Đang format CSS...")
    
    # Thêm xuống dòng sau dấu }
    css_content = re.sub(r'}', '}\n', css_content)
    
    # Thêm xuống dòng trước dấu {
    css_content = re.sub(r'{', ' {\n', css_content)
    
    # Thêm xuống dòng và indent cho dấu ;
    css_content = re.sub(r';', ';\n    ', css_content)
    
    # Thêm xuống dòng sau dấu ,
    css_content = re.sub(r',', ',\n', css_content)
    
    # Dọn dẹp các dòng trống thừa
    css_content = re.sub(r'\n\s*\n\s*\n', '\n\n', css_content)
    
    # Thêm comment headers cho các phần chính
    css_content = css_content.replace('@charset "UTF-8";', '@charset "UTF-8";\n\n/* ===============================================\n   SLIDES.CSS - FORMATTED VERSION\n   Được format từ slides.min.css để dễ đọc\n   =============================================== */\n')
    
    # Thêm indent cho các properties trong rules
    lines = css_content.split('\n')
    formatted_lines = []
    indent_level = 0
    
    for line in lines:
        line = line.strip()
        if not line:
            formatted_lines.append('')
            continue
            
        # Giảm indent trước }
        if line.endswith('}'):
            indent_level = max(0, indent_level - 1)
        
        # Thêm indent
        if line and not line.startswith('/*') and not line.startswith('@'):
            formatted_lines.append('    ' * indent_level + line)
        else:
            formatted_lines.append(line)
        
        # Tăng indent sau {
        if line.endswith('{'):
            indent_level += 1
    
    css_content = '\n'.join(formatted_lines)
    
    # Dọn dẹp và cải thiện format
    css_content = re.sub(r'\n\s*{\s*\n', ' {\n', css_content)
    css_content = re.sub(r';\s*\n\s*}', ';\n}', css_content)
    
    print(f"Đang ghi file: {output_file}")
    
    try:
        with open(output_file, 'w', encoding='utf-8') as f:
            f.write(css_content)
        print("✅ Hoàn thành! File CSS đã được format thành công.")
        return True
    except Exception as e:
        print(f"Lỗi khi ghi file: {e}")
        return False

def main():
    """Hàm main"""
    input_file = "Animated Landing Page Website Template/css/slides.min.css"
    output_file = "Animated Landing Page Website Template/css/slides-readable.css"
    
    if not os.path.exists(input_file):
        print(f"❌ Không tìm thấy file: {input_file}")
        return
    
    success = format_css(input_file, output_file)
    
    if success:
        print(f"\n🎉 Thành công!")
        print(f"📁 File gốc: {input_file}")
        print(f"📁 File mới: {output_file}")
        print(f"\n💡 Bạn có thể thay thế file gốc bằng file mới để sử dụng:")
        print(f"   cp '{output_file}' '{input_file}'")
    else:
        print("❌ Có lỗi xảy ra trong quá trình format!")

if __name__ == "__main__":
    main()
