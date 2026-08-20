import { fileToDataURL } from "@/lib/utils"

export async function uploadFile(file: File): Promise<{ src: string; name: string }> {
  const src = await fileToDataURL(file)
  return { src, name: file.name }
}