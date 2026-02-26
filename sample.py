import ollama

response = ollama.chat(model = "llama3",messages=[{"role": "user", "content": "hi"}])
print(response.get("message", {}).get("content", "I'm sorry, I couldn't process that."))