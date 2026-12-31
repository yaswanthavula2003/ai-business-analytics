from fastapi import FastAPI, HTTPException
from pydantic import BaseModel
from typing import List, Optional
from sklearn.linear_model import LinearRegression
from sklearn.ensemble import IsolationForest
from sklearn.preprocessing import StandardScaler
from sklearn.cluster import KMeans
import numpy as np
import logging

app = FastAPI(
    title="AI Business Analytics ML Service",
    version="2.0"
)

logging.basicConfig(level=logging.INFO)
logger = logging.getLogger(__name__)


# -------------------------------
# Request Models
# -------------------------------

class MonthlySale(BaseModel):
    month: str
    revenue: float


class ForecastRequest(BaseModel):
    monthly_sales: List[MonthlySale]


class AnomalyRequest(BaseModel):
    sales: List[dict]


class SegmentationRequest(BaseModel):
    customers: List[dict]


# -------------------------------
# Home
# -------------------------------

@app.get("/")
def home():
    return {
        "success": True,
        "message": "AI Business Analytics ML Service Running"
    }


# -------------------------------
# STEP 1: SALES FORECASTING
# -------------------------------

@app.post("/forecast")
def forecast_sales(request: ForecastRequest):

    try:
        monthly_sales = request.monthly_sales

        if len(monthly_sales) < 3:
            raise HTTPException(
                status_code=400,
                detail="At least 3 months of sales data are required."
            )

        monthly_sales = sorted(
            monthly_sales,
            key=lambda item: item.month
        )

        months = [item.month for item in monthly_sales]
        revenues = [float(item.revenue) for item in monthly_sales]

        if len(set(months)) != len(months):
            raise HTTPException(
                status_code=400,
                detail="Duplicate months found in sales data."
            )

        X = np.arange(len(revenues)).reshape(-1, 1)
        y = np.array(revenues)

        model = LinearRegression()
        model.fit(X, y)

        future_months = np.arange(
            len(revenues),
            len(revenues) + 3
        ).reshape(-1, 1)

        predictions = model.predict(future_months)
        predictions = np.maximum(predictions, 0)

        forecast = []

        from datetime import datetime

        last_month = datetime.strptime(
            months[-1], "%Y-%m"
        )

        year = last_month.year
        month = last_month.month

        for prediction in predictions:
            month += 1

            if month > 12:
                month = 1
                year += 1

            forecast.append({
                "month": f"{year:04d}-{month:02d}",
                "predicted_revenue": round(float(prediction), 2)
            })

        last_historical_revenue = revenues[-1]
        average_predicted_revenue = float(np.mean(predictions))
        final_predicted_revenue = float(predictions[-1])

        if last_historical_revenue > 0:
            growth = (
                (final_predicted_revenue - last_historical_revenue)
                / last_historical_revenue
            ) * 100
        else:
            growth = None

        if growth is None:
            trend = "Insufficient baseline"
        elif growth > 5:
            trend = "Growing"
        elif growth < -5:
            trend = "Declining"
        else:
            trend = "Stable"

        insight = (
            f"Expected revenue trend: {trend}. "
            f"Average predicted monthly revenue is "
            f"{average_predicted_revenue:.2f}."
        )

        return {
            "success": True,
            "historical": [
                {
                    "month": item.month,
                    "revenue": float(item.revenue)
                }
                for item in monthly_sales
            ],
            "forecast": forecast,
            "last_historical_revenue": round(
                last_historical_revenue, 2
            ),
            "average_predicted_revenue": round(
                average_predicted_revenue, 2
            ),
            "final_predicted_revenue": round(
                final_predicted_revenue, 2
            ),
            "expected_growth_percentage": (
                round(float(growth), 2)
                if growth is not None else None
            ),
            "trend": trend,
            "insight": insight
        }

    except HTTPException:
        raise

    except Exception as e:
        logger.exception("Forecasting failed")
        raise HTTPException(status_code=500, detail=str(e))


# -------------------------------
# STEP 2: SALES ANOMALY DETECTION
# -------------------------------

@app.post("/detect-anomalies")
def detect_anomalies(request: AnomalyRequest):

    try:
        sales = request.sales

        if len(sales) < 5:
            raise HTTPException(
                status_code=400,
                detail="At least 5 sales records are required."
            )

        revenues = np.array([
            float(item.get("revenue", item.get("total_amount", 0)))
            for item in sales
        ]).reshape(-1, 1)

        if not np.isfinite(revenues).all():
            raise HTTPException(
                status_code=400,
                detail="Sales data contains invalid revenue values."
            )

        model = IsolationForest(
            contamination=0.1,
            random_state=42
        )

        predictions = model.fit_predict(revenues)

        results = []

        for index, prediction in enumerate(predictions):

            is_anomaly = prediction == -1

            results.append({
                "index": index,
                "revenue": round(
                    float(revenues[index][0]), 2
                ),
                "status": (
                    "Anomaly" if is_anomaly else "Normal"
                ),
                "message": (
                    "Unusual sales value detected. "
                    "Please review this transaction."
                    if is_anomaly
                    else "Sales value is within the normal range."
                )
            })

        anomalies = [
            item for item in results
            if item["status"] == "Anomaly"
        ]

        return {
            "success": True,
            "total_records": len(results),
            "anomaly_count": len(anomalies),
            "normal_count": len(results) - len(anomalies),
            "results": results,
            "anomalies": anomalies
        }

    except HTTPException:
        raise

    except Exception as e:
        logger.exception("Anomaly detection failed")
        raise HTTPException(status_code=500, detail=str(e))


# -------------------------------
# STEP 3: CUSTOMER SEGMENTATION
# -------------------------------

@app.post("/customer-segmentation")
def customer_segmentation(request: SegmentationRequest):

    try:
        customers = request.customers

        if len(customers) < 3:
            raise HTTPException(
                status_code=400,
                detail="At least 3 unique customers are required."
            )

        customer_data = []

        for customer in customers:

            total_spent = float(
                customer.get("total_spent", 0)
            )

            total_orders = float(
                customer.get("total_orders", 0)
            )

            if not np.isfinite(total_spent) or not np.isfinite(total_orders):
                raise HTTPException(
                    status_code=400,
                    detail="Customer data contains invalid values."
                )

            customer_data.append([
                total_spent,
                total_orders
            ])

        X = np.array(customer_data)

        scaler = StandardScaler()
        X_scaled = scaler.fit_transform(X)

        model = KMeans(
            n_clusters=3,
            random_state=42,
            n_init=10
        )

        labels = model.fit_predict(X_scaled)

        # Order clusters by average spending.
        cluster_spending = {}

        for cluster in range(3):
            cluster_spending[cluster] = float(
                np.mean(X[labels == cluster, 0])
            )

        ordered_clusters = sorted(
            cluster_spending,
            key=cluster_spending.get
        )

        segment_names = {
            ordered_clusters[0]: "Low Value",
            ordered_clusters[1]: "Regular",
            ordered_clusters[2]: "High Value"
        }

        results = []

        for index, customer in enumerate(customers):

            cluster = int(labels[index])

            results.append({
                "customer_id": customer.get("customer_id"),
                "customer_name": customer.get(
                    "customer_name", "Unknown"
                ),
                "total_spent": float(
                    customer.get("total_spent", 0)
                ),
                "total_orders": int(
                    customer.get("total_orders", 0)
                ),
                "segment": segment_names[cluster]
            })

        segment_summary = {
            "Low Value": 0,
            "Regular": 0,
            "High Value": 0
        }

        for customer in results:
            segment_summary[customer["segment"]] += 1

        return {
            "success": True,
            "total_customers": len(results),
            "customers": results,
            "segment_summary": segment_summary
        }

    except HTTPException:
        raise

    except Exception as e:
        logger.exception("Customer segmentation failed")
        raise HTTPException(status_code=500, detail=str(e))
