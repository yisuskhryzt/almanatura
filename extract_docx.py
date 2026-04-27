from docx import Document

# Abrir el documento
doc = Document('08_Plantilla_Informe_Proyecto 2.docx')

# Extraer y imprimir todo el contenido
print("=== CONTENIDO COMPLETO DEL DOCUMENTO ===\n")

for para in doc.paragraphs:
    if para.text.strip():
        # Mostrar el nivel de encabezado si lo tiene
        print(para.text)

# Mostrar tablas si existen
if doc.tables:
    print("\n\n=== TABLAS EN EL DOCUMENTO ===\n")
    for table_idx, table in enumerate(doc.tables):
        print(f"\n--- TABLA {table_idx + 1} ---")
        for row_idx, row in enumerate(table.rows):
            row_data = [cell.text.strip() for cell in row.cells]
            print(" | ".join(row_data))
