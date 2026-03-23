import pandas

data = [200,300,400,600,1000]

df = pandas.DataFrame(data, columns=["Numbers"])


print("MIN-MAX Scaling")

df_min_max = (df - df.min()) / (df.max() - df.min())
df['MIN-MAX'] = df_min_max['Numbers']
print(df)

print("Z Score")
df_z_score = (df - df.mean()) / df.std()
df['Z-Score'] = df_z_score['Numbers']
print(df)

print("Z Score with absolute value")
df_z_score_abs = (df - df.mean()) / (abs(df - df.mean()).sum())/ len(df)
df['Z-Score Abs'] = df_z_score_abs['Numbers']
print(df)

print("Decimal Scaling")
df_decimal_scaling = df / 10**len(str(df['Numbers'].max()))
df['Decimal Scaling'] = df_decimal_scaling['Numbers']
print(df)